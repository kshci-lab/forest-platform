(() => {
    const dialog = document.getElementById('meetingAiLogDialog');
    const openButton = document.getElementById('meetingAiLogOpen');
    if (!dialog || !openButton) return;

    const form = document.getElementById('meetingAiLogUploadForm');
    const fileInput = document.getElementById('meetingAiLogFile');
    const uploadButton = document.getElementById('meetingAiLogUploadButton');
    const status = document.getElementById('meetingAiLogStatus');
    const list = document.getElementById('meetingAiLogList');
    const previewSection = document.getElementById('meetingAiLogPreviewSection');
    const previewSummary = document.getElementById('meetingAiLogPreviewSummary');
    const preview = document.getElementById('meetingAiLogPreview');
    const suggestionControls = document.getElementById('meetingAiSuggestionControls');
    const targetMode = document.getElementById('meetingAiTargetMode');
    const targetContext = document.getElementById('meetingAiTargetContext');
    const consent = document.getElementById('meetingAiConsent');
    const analyzeButton = document.getElementById('meetingAiAnalyzeButton');
    const selectTargetButton = document.getElementById('meetingAiSelectTargetButton');
    const suggestionsSection = document.getElementById('meetingAiSuggestionsSection');
    const suggestionsSummary = document.getElementById('meetingAiSuggestionsSummary');
    const suggestionsList = document.getElementById('meetingAiSuggestions');
    const followupQuestions = document.getElementById('meetingAiFollowupQuestions');
    const csrfToken = window.meetingAiLogCsrfToken || '';
    let currentLog = null;
    const selectedLogs = new Map();
    let currentAnalysisTarget = null;
    let resultTarget = null;
    let resultMode = null;

    async function request(action, values = {}, endpoint = 'php/meeting_ai_logs.php') {
        const body = new FormData();
        body.append('action', action);
        body.append('csrf_token', csrfToken);
        Object.entries(values).forEach(([key, value]) => body.append(key, value));
        const response = await fetch(endpoint, { method: 'POST', body, credentials: 'same-origin' });
        let result;
        try { result = await response.json(); }
        catch (_) { throw new Error('サーバー応答を読み取れませんでした。DB設定とマイグレーションの適用状態を確認してください。'); }
        if (!response.ok || !result.success) throw new Error(result.error || '処理に失敗しました。');
        return result;
    }

    function textElement(tag, text, className) {
        const element = document.createElement(tag);
        element.textContent = text || '';
        if (className) element.className = className;
        return element;
    }

    function getSelectedTarget(mode) {
        if (mode === 'questions') {
            if (typeof _jm === 'undefined' || !_jm || typeof _jm.get_selected_node !== 'function') return null;
            const node = _jm.get_selected_node();
            if (!node) return null;
            return { id: String(node.id), content: String(node.topic || node.data?.topic || '選択ノード') };
        }
        if (typeof defaultThinkingProcess === 'undefined' || !defaultThinkingProcess) return null;
        const network = defaultThinkingProcess.ownNetwork;
        const visibleSelection = network && network.getSelectedNodes ? network.getSelectedNodes()[0] : null;
        const selected = visibleSelection || defaultThinkingProcess.selectId;
        const node = selected ? defaultThinkingProcess.nodes.get(selected) : null;
        if (!node) return null;
        return { id: String(selected), content: String(node.label || node.content || '選択ノード') };
    }

    function updateTargetContext() {
        currentAnalysisTarget = getSelectedTarget(targetMode.value);
        const label = targetMode.value === 'questions' ? '問いノードの追加先' : '研究手段の追加先';
        analyzeButton.disabled = selectedLogs.size === 0 || !consent.checked || !currentAnalysisTarget;
        const selectedNames = Array.from(selectedLogs.values()).map((log) => log.meeting_name || log.source_filename);
        targetContext.textContent = `${selectedLogs.size}件の資料をAI解析対象に選択中${selectedNames.length ? `: ${selectedNames.join('、')}` : ''}。 ${currentAnalysisTarget ? `${label}: 「${currentAnalysisTarget.content}」` : `${label}: マップ上で親ノードを選択してください。`}`;
    }

    function renderSuggestions(result) {
        suggestionsList.replaceChildren();
        followupQuestions.replaceChildren();
        suggestionsSummary.textContent = [result.analysis_notice, result.summary || '資料から次の候補を作成しました。'].filter(Boolean).join(' ');
        if (!result.suggestions.length) {
            suggestionsList.append(textElement('p', '候補を作成できませんでした。発話内容を確認する質問を参考にしてください。'));
        }
        result.suggestions.forEach((suggestion) => {
            const card = document.createElement('article');
            card.className = 'meeting-ai-suggestion-card';
            const heading = textElement('strong', resultMode === 'questions' ? '問い候補' : '研究手段候補');
            const editor = document.createElement('textarea');
            editor.setAttribute('aria-label', '提案候補の編集');
            editor.value = suggestion.text || '';
            card.append(heading, editor, textElement('p', suggestion.reason || ''));

            const evidenceHeading = textElement('strong', '根拠');
            card.append(evidenceHeading);
            if (!suggestion.evidence || !suggestion.evidence.length) {
                card.append(textElement('p', '根拠となる資料箇所を特定できませんでした。'));
            } else {
                suggestion.evidence.forEach((item) => {
                    const quote = document.createElement('div');
                    quote.className = 'meeting-ai-evidence';
                    quote.append(textElement('small', `箇所 ${item.index}${item.locator ? ` · ${item.locator}` : ''}`));
                    quote.append(document.createTextNode(item.prefix || ''));
                    if (item.quote) {
                        const highlighted = document.createElement('mark');
                        highlighted.textContent = item.quote;
                        quote.append(highlighted);
                    }
                    quote.append(document.createTextNode(item.suffix || ''));
                    card.append(quote);
                });
            }
            [['前提', suggestion.assumptions], ['不明点', suggestion.unknowns]].forEach(([title, values]) => {
                const entries = Array.isArray(values) ? values.filter(Boolean) : [];
                card.append(textElement('strong', title));
                if (!entries.length) card.append(textElement('p', '特に挙げられていません。'));
                else {
                    const ul = document.createElement('ul');
                    entries.forEach((entry) => ul.append(textElement('li', entry)));
                    card.append(ul);
                }
            });

            const actions = document.createElement('div');
            actions.className = 'meeting-ai-card-actions';
            const adopt = textElement('button', 'この候補を編集内容でマップに追加');
            adopt.type = 'button';
            adopt.addEventListener('click', () => adoptSuggestion(editor, adopt));
            const reject = textElement('button', '却下');
            reject.type = 'button';
            reject.className = 'reject';
            reject.addEventListener('click', () => card.remove());
            actions.append(adopt, reject);
            card.append(actions);
            suggestionsList.append(card);
        });
        if (result.questions && result.questions.length) {
            followupQuestions.append(textElement('strong', '追加で確認するとよいこと'));
            const ul = document.createElement('ul');
            result.questions.forEach((question) => ul.append(textElement('li', question)));
            followupQuestions.append(ul);
        }
        suggestionsSection.hidden = false;
    }

    async function adoptSuggestion(editor, button) {
        const content = editor.value.trim();
        if (!content || !resultTarget || !resultMode) { status.textContent = '候補文と追加先ノードを確認してください。'; return; }
        button.disabled = true;
        button.textContent = 'マップに追加しています…';
        try {
            let added = false;
            if (resultMode === 'questions') {
                if (!resultTarget || typeof add_Qnode !== 'function') throw new Error('問いノード追加機能を利用できません。');
                const newNodeId = await add_Qnode(content, resultTarget.id);
                added = Boolean(newNodeId);
            } else {
                if (!resultTarget || typeof defaultThinkingProcess === 'undefined' || !defaultThinkingProcess || typeof defaultThinkingProcess.addMeetingAiSuggestedMeans !== 'function') {
                    throw new Error('研究手段ノード追加機能を利用できません。');
                }
                added = defaultThinkingProcess.addMeetingAiSuggestedMeans(resultTarget.id, content);
            }
            if (!added) throw new Error('マップへの追加に失敗しました。候補と追加先を確認してください。');
            button.textContent = 'マップに追加済み';
            status.textContent = `「${content}」を${resultMode === 'questions' ? '問いノード' : '研究手段ノード'}として追加しました。`;
        } catch (error) {
            button.disabled = false;
            button.textContent = 'この候補を編集内容でマップに追加';
            status.textContent = error.message;
        }
    }

    async function analyzeCurrentLog() {
        if (selectedLogs.size === 0 || !consent.checked) return;
        updateTargetContext();
        if (!currentAnalysisTarget) return;
        resultTarget = { ...currentAnalysisTarget };
        resultMode = targetMode.value;
        analyzeButton.disabled = true;
        const originalText = analyzeButton.textContent;
        analyzeButton.textContent = '解析しています…';
        suggestionsSection.hidden = true;
        status.textContent = '選択した資料の本文とマップ文脈をOpenAIに送信しています…';
        try {
            const result = await request('analyze', {
                log_uuids: JSON.stringify(Array.from(selectedLogs.keys())),
                target_mode: resultMode,
                selected_node_id: resultTarget.id,
                selected_node_content: resultTarget.content
            }, 'php/ai_meeting_map_suggestions.php');
            renderSuggestions(result);
            status.textContent = '候補を作成しました。候補はまだマップに追加されていません。';
        } catch (error) {
            suggestionsSummary.textContent = `AI提案を取得できませんでした: ${error.message}`;
            suggestionsList.replaceChildren();
            followupQuestions.replaceChildren();
            suggestionsSection.hidden = false;
            status.textContent = error.message;
        }
        finally {
            analyzeButton.textContent = originalText;
            updateTargetContext();
        }
    }

    async function loadList() {
        list.replaceChildren();
        const result = await request('list');
        if (!result.logs.length) {
            list.append(textElement('p', 'この研究マップに保存されたログはありません。'));
            return;
        }
        const ul = document.createElement('ul');
        ul.className = 'meeting-ai-log-list';
        result.logs.forEach((log) => {
            const item = document.createElement('li');
            const meta = document.createElement('div');
            meta.className = 'meeting-ai-log-meta';
            meta.append(textElement('strong', log.meeting_name || log.source_filename));
            const formatLabel = ({ xml: 'XML', pdf: 'PDF', docx: 'Word' })[log.source_format] || '資料';
            meta.append(textElement('small', `${formatLabel} · ${log.source_filename} · ${log.transcript_count}箇所 · ${log.created_at}`));
            const actions = document.createElement('div');
            actions.className = 'meeting-ai-log-actions';
            const selectionLabel = document.createElement('label');
            selectionLabel.className = 'meeting-ai-log-select';
            const selection = document.createElement('input');
            selection.type = 'checkbox';
            selection.checked = selectedLogs.has(log.log_uuid);
            selection.setAttribute('aria-label', `${log.meeting_name || log.source_filename}をAI解析対象に選択`);
            selection.addEventListener('change', () => {
                if (selection.checked && selectedLogs.size >= 5) {
                    selection.checked = false;
                    status.textContent = 'AI解析に選択できる資料は最大5件です。';
                    return;
                }
                if (selection.checked) selectedLogs.set(log.log_uuid, log);
                else selectedLogs.delete(log.log_uuid);
                consent.checked = false;
                suggestionsSection.hidden = true;
                updateTargetContext();
            });
            selectionLabel.append(selection, textElement('span', 'AI解析に選択'));
            const detailButton = textElement('button', '資料を確認する');
            detailButton.type = 'button';
            detailButton.addEventListener('click', () => showDetail(log.log_uuid));
            const deleteButton = textElement('button', '削除', 'delete');
            deleteButton.type = 'button';
            deleteButton.addEventListener('click', () => deleteLog(log.log_uuid));
            actions.append(selectionLabel, detailButton, deleteButton);
            item.append(meta, actions);
            ul.append(item);
        });
        list.append(ul);
    }

    async function showDetail(logUuid) {
        status.textContent = '抽出本文を読み込んでいます…';
        try {
            const result = await request('detail', { log_uuid: logUuid });
            const log = result.log;
            currentLog = log;
            preview.replaceChildren();
            const formatLabel = ({ xml: '発話', pdf: 'ページ', docx: '段落' })[log.source_format] || '箇所';
            previewSummary.textContent = `${log.meeting_name} · ${log.transcript_count}${formatLabel}`;
            log.transcripts.forEach((transcript) => {
                const item = document.createElement('li');
                const locator = transcript.locator || [transcript.timestamp, transcript.speaker].filter(Boolean).join(' · ') || '位置情報なし';
                item.append(textElement('small', locator));
                item.append(document.createTextNode(transcript.text || ''));
                preview.append(item);
            });
            previewSection.hidden = false;
            suggestionControls.hidden = false;
            suggestionsSection.hidden = true;
            consent.checked = false;
            updateTargetContext();
            status.textContent = log.source_format === 'xml'
                ? 'XMLではTranscriptの発話のみを表示・解析します。ChatsとAccessLogsは対象に含めません。'
                : '抽出した本文箇所を確認してください。元ファイルと抽出本文は本人が削除するまで保存されます。';
        } catch (error) { status.textContent = error.message; }
    }

    async function deleteLog(logUuid) {
        if (!window.confirm('この資料の元ファイルと抽出本文を削除しますか？この操作は取り消せません。')) return;
        status.textContent = '削除しています…';
        try {
            await request('delete', { log_uuid: logUuid });
            selectedLogs.delete(logUuid);
            if (currentLog && currentLog.log_uuid === logUuid) {
                currentLog = null;
                suggestionControls.hidden = true;
                suggestionsSection.hidden = true;
                consent.checked = false;
                analyzeButton.disabled = true;
            }
            previewSection.hidden = true;
            preview.replaceChildren();
            status.textContent = '資料と抽出本文を削除しました。';
            await loadList();
            updateTargetContext();
        } catch (error) { status.textContent = error.message; }
    }

    openButton.addEventListener('click', async () => {
        dialog.showModal();
        suggestionControls.hidden = false;
        updateTargetContext();
        status.textContent = '';
        try { await loadList(); }
        catch (error) { status.textContent = error.message; }
    });
    document.getElementById('meetingAiLogClose').addEventListener('click', () => dialog.close());
    selectTargetButton.addEventListener('click', () => {
        dialog.close();
        status.textContent = 'マップ上で追加先にするノードを選び、研究ミーティング資料をもう一度開いてください。';
    });
    targetMode.addEventListener('change', () => {
        consent.checked = false;
        suggestionsSection.hidden = true;
        updateTargetContext();
    });
    consent.addEventListener('change', updateTargetContext);
    analyzeButton.addEventListener('click', analyzeCurrentLog);
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const file = fileInput.files && fileInput.files[0];
        if (!file) { status.textContent = 'XML・PDF・Word（.docx）ファイルを選択してください。'; return; }
        if (file.size > 20 * 1024 * 1024) { status.textContent = 'ファイルは20 MB以下のものを選択してください。'; return; }
        uploadButton.disabled = true;
        status.textContent = '資料を検証して本文を抽出・保存しています…';
        try {
            const result = await request('upload', { meeting_file: file });
            fileInput.value = '';
            await loadList();
            if (selectedLogs.size < 5) selectedLogs.set(result.log.log_uuid, result.log);
            await showDetail(result.log.log_uuid);
            await loadList();
            updateTargetContext();
            status.textContent = `${result.log.source_filename}から${result.log.transcript_count}箇所を抽出して保存しました。${result.log.analysis_notice || ''} AIへの送信はまだ行っていません。`;
        } catch (error) { status.textContent = error.message; }
        finally { uploadButton.disabled = false; }
    });
})();
