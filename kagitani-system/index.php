<?php
session_start();
if (empty($_SESSION['MEETING_AI_LOG_CSRF'])) {
    $_SESSION['MEETING_AI_LOG_CSRF'] = bin2hex(random_bytes(32));
}
require("../php/connect_db.php");
require("php/sheet.php");

// ログイン状態のチェック
if (!isset($_SESSION["USERID"]) ) { //ログイン出来ていない
    header("Location: ../logout.php");
    exit;
}

if( (isset($_POST["sheetbtn"])) ||   //シート選択ボタンが押された
    (isset($_SESSION["USERID"]) && !isset($_SESSION["MAPID"]) )) { //ログインは出来ているがシート未選択の場合
    header("Location: select_sheet.php");
    $_SESSION["MAPID"] = null; //シート選択画面に遷移させた時にMAPIDをリセット
}

if(isset($_POST["logout"])){ //logoutボタンが押された
    // alert("本当にログアウトしますか？");
    
    // 時間があれば確認ダイアログを作る
    header("Location: ../logout.php");
    exit;
}

if(isset($_POST["myFileImage"])){ //imageFileImage
    // print("画像");

    if (!empty($_FILES['ImageFile']['name'])) {
        $uuid = uniqid();
        $name = $_FILES['ImageFile']['name'];
        $type = $_FILES['ImageFile']['type'];
        $content = file_get_contents($_FILES['ImageFile']['tmp_name']);
        $size = $_FILES['ImageFile']['size'];

        $sql = "INSERT INTO images(image_id, image_name, image_type, image_content, image_size, created_at)
      VALUES ('$uuid', :image_name, :image_type, :image_content, :image_size, now())";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':image_name', $name, PDO::PARAM_STR);
        $stmt->bindValue(':image_type', $type, PDO::PARAM_STR);
        $stmt->bindValue(':image_content', $content, PDO::PARAM_STR);
        $stmt->bindValue(':image_size', $size, PDO::PARAM_INT);
        $stmt->execute();
    }
    header("Location: index.php");
    // CreateSlide_Image();
    // header("Location: select_sheet.php");
    exit();
}


?>

<!DOCTYPE html>
<!-- ここから大槻修正 -->
<html lang="en">
    <!-- ここまで大槻修正 -->
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <title>自己調整学習支援システム</title>
        <link rel="icon" type="image/png" href="image/favicon.png">
        <link type="text/css" rel="stylesheet" href="../css/jsmind.css" />
        <link rel="stylesheet" type="text/css" href="../css/item.css">
        <link rel="stylesheet" type="text/css" href="css/font.css">
        <link rel="stylesheet" type="text/css" href="css/jquery.cleditor.css">
        <link rel="stylesheet" type="text/css" href="css/ui.css">
        <link rel="stylesheet" type="text/css" href="css/style.css?v=<?=time()?>" />
        <link rel="stylesheet" type="text/css" href="css/smart-goals.css">
        <link rel="stylesheet" type="text/css" href="css/goal.css">
        <link rel="stylesheet" type="text/css" href="../css/button.css">
        <link rel="stylesheet" type="text/css" href="css/feedback-style.css?v=<?=time()?>">
        <link rel="stylesheet" type="text/css" href="css/meeting-ai-logs.css?v=3">
        <!-- <link rel="stylesheet" type="text/css" href="../css/thinking-process-network.css" /> -->
        
        <style>
        /* 問い一覧のスタイリング - 最高優先度 */
        #testxml ul {
            list-style: none !important;
            margin: 0 0 8px 0 !important;
            padding: 8px 12px !important;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%) !important;
            border: 1px solid #dee2e6 !important;
            border-radius: 6px !important;
            transition: all 0.2s ease !important;
            cursor: pointer !important;
            display: flex !important;
            align-items: center !important;
            gap: 8px !important;
        }

        #testxml ul:hover {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%) !important;
            border-color: #2196f3 !important;
            transform: translateY(-1px) !important;
            box-shadow: 0 2px 8px rgba(33, 150, 243, 0.15) !important;
        }

        #testxml ul img {
            width: 16px !important;
            height: 16px !important;
            opacity: 0.7 !important;
            transition: opacity 0.2s ease !important;
            flex-shrink: 0 !important;
        }

        #testxml ul:hover img {
            opacity: 1 !important;
        }

        #testxml ul a {
            color: #495057 !important;
            text-decoration: none !important;
            font-weight: 500 !important;
            font-size: 13px !important;
            line-height: 1.4 !important;
            flex: 1 !important;
            transition: color 0.2s ease !important;
        }

        #testxml ul:hover a {
            color: #1976d2 !important;
        }

        #intention ul, #rationality ul {
            list-style: none !important;
            margin: 0 0 8px 0 !important;
            padding: 8px 12px !important;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%) !important;
            border: 1px solid #dee2e6 !important;
            border-radius: 6px !important;
            transition: all 0.2s ease !important;
            cursor: pointer !important;
            display: flex !important;
            align-items: center !important;
            gap: 8px !important;
        }

        #intention ul:hover, #rationality ul:hover {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%) !important;
            border-color: #2196f3 !important;
            transform: translateY(-1px) !important;
            box-shadow: 0 2px 8px rgba(33, 150, 243, 0.15) !important;
        }

        #intention ul img, #rationality ul img {
            width: 16px !important;
            height: 16px !important;
            opacity: 0.7 !important;
            transition: opacity 0.2s ease !important;
            flex-shrink: 0 !important;
        }

        #intention ul:hover img, #rationality ul:hover img {
            opacity: 1 !important;
        }

        #intention ul a, #rationality ul a {
            color: #495057 !important;
            text-decoration: none !important;
            font-weight: 500 !important;
            font-size: 13px !important;
            line-height: 1.4 !important;
            flex: 1 !important;
            transition: color 0.2s ease !important;
        }

        #intention ul:hover a, #rationality ul:hover a {
            color: #1976d2 !important;
        }
        
        /* ハンバーガーメニューのタブナビゲーション */
        .tab-navigation {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .dropdown-tab-item {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 8px 12px;
            font-size: 12px;
            color: #495057;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: left;
            width: 100%;
        }
        
        .dropdown-tab-item:hover {
            background: #e9ecef;
            color: #333;
        }
        
        .dropdown-tab-item.active {
            background: #405dca;
            color: white;
            border-color: #405dca;
        }
        </style>
<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
  var showBtn = document.getElementById('showQuestionsBtn');
  var listDiv = document.getElementById('questionsList');
  if (showBtn && listDiv) {
    showBtn.addEventListener('click', function() {
      if (listDiv.style.display === 'none' || listDiv.style.display === '') {
        listDiv.style.display = 'block';
        // TODO: 問い一覧の内容をここでセットする（例: listDiv.innerHTML = ...）
      } else {
        listDiv.style.display = 'none';
      }
    });
  }
});
</script>

<?php
// 出力: ページ読み込み時にブラウザのコンソールへ、object_nodes の最新 updated_at を持つ object_map_id を表示する
$latest_map_id = null;
try {
        $q = "SELECT node_id FROM object_nodes ORDER BY updated_at DESC LIMIT 1";
        $r = $mysqli->query($q);
        if ($r && ($row = $r->fetch_assoc())) {
                $latest_map_id = isset($row['node_id']) ? $row['node_id'] : null;
        }
} catch (Exception $e) {
        // ignore
}
?>
<script type="text/javascript">
    (function(){
        try{
            console.log('最新 node_id:', <?php echo json_encode($latest_map_id, JSON_UNESCAPED_UNICODE); ?>);
        }catch(e){/* ignore */}
    })();
    // グローバル変数としてMAPID等を設定
    window.MAPID = <?php echo json_encode(isset($_SESSION['MAPID']) ? $_SESSION['MAPID'] : null, JSON_UNESCAPED_UNICODE); ?>;
    window.USERID = <?php echo json_encode(isset($_SESSION['USERID']) ? $_SESSION['USERID'] : '', JSON_UNESCAPED_UNICODE); ?>;
    window.USER_USERNAME = <?php 
        $username = '';
        if (isset($_SESSION['HCIMLAB_SSO_CLAIMS'])) {
            $username = isset($_SESSION['HCIMLAB_SSO_CLAIMS']['username']) ? $_SESSION['HCIMLAB_SSO_CLAIMS']['username'] : (isset($_SESSION['HCIMLAB_SSO_CLAIMS']['preferred_username']) ? $_SESSION['HCIMLAB_SSO_CLAIMS']['preferred_username'] : '');
        }
        echo json_encode($username, JSON_UNESCAPED_UNICODE);
    ?>;
</script>

        <script type="text/javascript" src="js/jquery-1.8.2.min.js"></script>
        <script type="text/javascript" src="js/jquery-ui.min.js"></script>
        <script type="text/javascript" src="js/jsmind.js?v=<?=time()?>"></script>
        <script type="text/javascript" src="js/jsmind.draggable.js"></script>
        <script type="text/javascript" src="../js/vis-network.min.js"></script>

        <script src="js/jquery.autosize.js"></script>
        <script src="js/jquery.autosize.min.js"></script>

        <script type="text/javascript" src="js/version_update.js"></script>
        <script type="text/javascript" src="js/get_thinking.js"></script>
        <script type="text/javascript" src="js/jsmind.screenshot.js"></script>
        <script type="text/javascript" src="js/change_tab.js"></script>
        <script type="text/javascript" src="../js/meeting-reflection-network.js"></script>
        <link rel="stylesheet" type="text/css" href="../css/meeting-reflection-network.css" />
        <script type="text/javascript" src="js/navigator.js"></script>
        <script type="module" src="js/object-network-main.js"></script>
        <script type="text/javascript" src="js/object-network.js?v=<?=time()+16?>"></script>
        <link rel="stylesheet" type="text/css" href="css/object-network.css" />
        <link rel="stylesheet" type="text/css" href="css/research-overview.css?v=<?=time()?>">
        <link rel="stylesheet" type="text/css" href="css/feedbackTooltip.css" />
        <script type="text/javascript" src="js/timeline_slider.js"></script>
        <script type="text/javascript" src="js/goal_list.js?v=<?=time()?>"></script>
        <script type="text/javascript" src="js/journal_report.js?v=<?=time()+22?>"></script>
        <script type="text/javascript">
        window.onbeforeunload = function(e) {e.returnValue = "ページを離れようとしています。よろしいですか？";}
        
        // タブ切り替え機能
        function switchTab(tabId, evt) {
            // 全てのタブコンテンツを非表示
            const tabContents = document.querySelectorAll('.tabcontent > div');
            tabContents.forEach(tab => {
                tab.style.display = 'none';
            });
            
            // 選択されたタブを表示
            const selectedTab = document.getElementById(tabId);
            if (selectedTab) {
                selectedTab.style.display = 'block';
            }
            
            // ハンバーガーメニューのタブボタンの状態を更新
            const tabButtons = document.querySelectorAll('.dropdown-tab-item');
            tabButtons.forEach(button => {
                button.classList.remove('active');
            });
            
            // クリックされたボタンをアクティブに
            // inline onclick などで渡されたイベントを優先、未定義ならonclick属性で一致するボタンを探す
            var activeButton = null;
            if (evt && evt.target) {
                activeButton = evt.target;
            } else if (typeof event !== 'undefined' && event && event.target) {
                activeButton = event.target;
            } else {
                // onclick="switchTab('tab01')" のようなボタンを探す
                var buttons = document.querySelectorAll('.dropdown-tab-item');
                buttons.forEach(function(btn) {
                    var onclick = btn.getAttribute('onclick') || '';
                    if (onclick.indexOf("switchTab('" + tabId + "')") !== -1 || onclick.indexOf('switchTab(\"' + tabId + '\"') !== -1) {
                        activeButton = btn;
                    }
                });
            }
            if (activeButton && activeButton.classList) activeButton.classList.add('active');
            
            // メニューを閉じる
            const hamburgerMenu = document.querySelector('.hamburger-menu');
            if (hamburgerMenu) hamburgerMenu.classList.remove('active');
        }
        
     
        
        // ハンバーガーメニューのクリックイベント
        document.addEventListener('DOMContentLoaded', function() {
            const hamburgerMenu = document.querySelector('.hamburger-menu');
            if (!hamburgerMenu) return;

            hamburgerMenu.addEventListener('click', function(e) {
                // Prevent click from propagating to document
                e.stopPropagation();
                // If clicking inside the dropdown menu itself, don't toggle
                if (e.target.closest('.dropdown-menu')) return;
                
                hamburgerMenu.classList.toggle('active');
            });
            
            // メニュー外をクリックしたら閉じる
            document.addEventListener('click', function(e) {
                if (!hamburgerMenu.contains(e.target)) {
                    hamburgerMenu.classList.remove('active');
                }
            });
            
            // 初期タブ表示設定
            switchTab('tab01');
            
            // フィードバックエリアを表示
            const feedbackArea = document.getElementById('feedback_area');
            if (feedbackArea) {
                feedbackArea.style.display = 'block';
            }
            
            if (typeof startNodeCountUpdater === 'function') {
                startNodeCountUpdater();
            }});
        </script>

        <!-- <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
             <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.7.2/css/all.css" integrity="sha384-fnmOCqbTlWIlj8LyTjo7mOUStjsKC4pOpQbqyi7RrhN7udi9RwhKkMHpvLbHG9Sr" crossorigin="anonymous"> -->

    </head>
        <style>
            /* 高級感のある教訓一覧ボタン（青×ゴールド） */
            #show-lessons-btn{
                position:fixed;top:calc(35px / 2 + 7px);right:300px;z-index:9999;
                transform:translateY(-50%);
                padding:3px 10px;font-size:12px;font-weight:600;letter-spacing:0.03em;
                height:25px;line-height:1;
                color:#f4e4a6;
                background:linear-gradient(180deg, #4a6fa5 0%, #2c4a7c 30%, #1a3a6c 70%, #0f2850 100%);
                border:2px solid #c9a227;border-radius:6px;
                box-shadow:0 2px 8px rgba(0,0,0,0.25), inset 0 1px 0 rgba(255,255,255,0.15);
                cursor:pointer;
                transition:transform .14s ease, box-shadow .24s ease, background .24s ease;
                display:flex;align-items:center;gap:6px;
            }
            #show-lessons-btn::before{
                content:"📖";
                font-size:12px;
            }
            #show-lessons-btn:hover{
                transform:translateY(calc(-50% - 1px));
                background:linear-gradient(180deg, #5a7fb5 0%, #3c5a8c 30%, #2a4a7c 70%, #1f3860 100%);
                border-color:#d9b237;
                box-shadow:0 4px 12px rgba(0,0,0,0.3), inset 0 1px 0 rgba(255,255,255,0.2), 0 0 6px rgba(201,162,39,0.4);
            }
            #show-lessons-btn:active{
                transform:translateY(-50%);
                box-shadow:0 1px 4px rgba(0,0,0,0.2), inset 0 1px 0 rgba(255,255,255,0.1);
            }
            #show-lessons-btn:focus{outline:none;}
            #show-lessons-btn:focus-visible{
                box-shadow:0 0 0 2px rgba(201,162,39,0.5), 0 2px 8px rgba(0,0,0,0.25);
            }
        </style>
    <body id="all">
        <!-- 言語切替スライダー -->

                <!-- SRL sidebar toggle moved into header -->
                <div id="srlSidebarBackdrop" class="srl-sidebar-backdrop" aria-hidden="true"></div>
                <aside id="srlSidebar" class="srl-sidebar" aria-hidden="true">
                    <div class="srl-sidebar-header">
                        <span class="srl-sidebar-title">SRL</span>
                        <button id="srlSidebarClose" class="srl-sidebar-close" type="button" aria-label="Close">×</button>
                    </div>
                    <div class="srl-sidebar-tabs">
                        <button class="srl-tab is-active" type="button" data-tab="journal">
                            <span id="srlTabJournalText">SRLジャーナル一覧</span>
                            <span id="addCycleBtn" class="btn-add-cycle" title="SRLジャーナルを追加できます">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            </span>
                        </button>
                        <button class="srl-tab" type="button" data-tab="lessons"><span id="srlTabLessonsText">教訓一覧</span></button>
                    </div>
                    <div class="srl-sidebar-body">
                        <div class="srl-tab-panel is-active" data-tab-panel="journal">
                            <div id="srlSidebarJournal"></div>
                        </div>
                        <div class="srl-tab-panel" data-tab-panel="lessons">
                            <div class="srl-lessons-subtabs">
                                <button class="srl-lessons-subtab is-active" type="button" data-subtab="srl" title="SRLジャーナルカードから生まれた教訓"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-right: 4px;"><path d="M7 20h10"></path><path d="M10 20c5.5-2.5.8-6.4 3-10"></path><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"></path><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"></path></svg><span id="srlLessonSubtabSrlText">ジャーナルカードから</span></button>
                                <button class="srl-lessons-subtab" type="button" data-subtab="map" title="SRL整理マップの手段ノードから生まれた教訓"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-right: 4px;"><path d="M7 20h10"></path><path d="M10 20c5.5-2.5.8-6.4 3-10"></path><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"></path><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"></path></svg><span id="srlLessonSubtabMapText">手段ノードから</span></button>
                            </div>
                            <div class="srl-lessons-subpanel is-active" data-subpanel="srl">
                                <div id="srlLessonsBodySrl"></div>
                            </div>
                            <div class="srl-lessons-subpanel" data-subpanel="map">
                                <div id="srlLessonsBodyMap"></div>
                            </div>
                        </div>
                    </div>
                    <div class="srl-sidebar-resize" role="separator" aria-orientation="vertical" aria-label="Resize SRL sidebar"></div>
                </aside>
                <aside id="inquirySidebar" class="inquiry-sidebar" aria-hidden="true">
                    <div class="inquiry-sidebar-header">
                        <span class="inquiry-sidebar-title" id="inquirySidebarTitleText">問い一覧</span>
                        <button id="inquirySidebarClose" class="inquiry-sidebar-close" type="button" aria-label="Close">×</button>
                    </div>
                    <div class="inquiry-sidebar-body">
                        <div class="inquiry_area">
                            <div class="search-container-root">
                                <div class="search-box-wrapper">
                                    <button id="showQuestionsBtn" title="すべての問いを表示" onclick="showGeneration();">すべて</button>
                                    <input type="text" id="questionSearchInput" class="question-search-input" placeholder="問いを絞り込む..." oninput="updateFilter(this.value, [])">
                                </div>
                                <div class="search-suggest-dropdown" id="searchSuggestDropdown"></div>
                            </div>

                            <!-- <div id="questionsList" style="display:none; background:#f8f9fa; border:1px solid #dee2e6; border-radius:4px; padding:8px; margin-bottom:8px; max-height:120px; overflow-y:auto;"></div> -->
                            <div style="background-color: #69a7ff; color: white; padding: 3px 6px; text-align: center; font-weight: bold; margin-bottom: 7px; border-radius: 4px; font-size: 12px;"><span id="inquiryAreaTitle">【情報の表出化】</span></div>
                            <div id="testxml"></div>
                            <div id="ont"></div>
                            <div id="intention"></div>
                            <!-- Rationality header removed to eliminate extra spacing under inquiry_area -->
                            <div id="rationality"></div>
                        </div>
                        <div class="inquiry-list-footer-tip">適切な問いが見つからないと感じた場合は、「問いノード追加」から自分だけの問いを作ってみましょう！</div>
                    </div>
                    <div class="inquiry-sidebar-resize" role="separator" aria-orientation="vertical" aria-label="Resize inquiry sidebar"></div>
                </aside>
                <style>
                .switch {
                    position: relative;
                    display: inline-block;
                    width: 46px;
                    height: 24px;
                }
                .switch input {
                    opacity: 0;
                    width: 0;
                    height: 0;
                }
                .slider {
                    position: absolute;
                    cursor: pointer;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background-color: #ccc;
                    transition: .4s;
                    border-radius: 24px;
                }
                .slider:before {
                    position: absolute;
                    content: "";
                    height: 18px;
                    width: 18px;
                    left: 3px;
                    bottom: 3px;
                    background-color: white;
                    transition: .4s;
                    border-radius: 50%;
                }
                input:checked + .slider {
                    background-color: #2196F3;
                }
                input:checked + .slider:before {
                    transform: translateX(22px);
                }
                .slider.round {
                    border-radius: 24px;
                }
                .slider.round:before {
                    border-radius: 50%;
                }
                </style>
        <div id="language-switching-message" style="display:none;position:fixed;top:50px;right:30px;background:#fff3cd;color:#856404;padding:8px 18px;border-radius:7px;box-shadow:0 2px 8px #ccc;z-index:9999;font-size:16px;">言語切り替え中・・・</div>
        <script>
        // 言語テキスト辞書（主要ボタン）
        const langDict = {
            ja: {
                'processMenuTitle': '進捗記録',
                'processMenuStart': '開始',
                'processMenuComplete': '完了',
                'processMenuPause': '中断',
                'processMenuReason': '理由を記述',
                'processMenuDeadline': '優先順位を設定',
                'processMenuCancel': 'キャンセル',
                'reasonPurposeTitle': '【理由・目的】',
                'rationalityTitle': '【合理性】',
                'lang-label-ja': '日本語',
                'lang-label-en': 'English',
                'addWeeklyGoalBtn': '新しい活動サイクルを追加',
                'addWeeklyGoalMenuLabel': '小目標に追加',
                'showThinkingProcessMapBtn': 'この問いノードのSRL整理マップを作成',
                'sheetbtn': 'シート選択画面に戻る',
                'logout': 'ログアウト',
                'addQNodeText': '問いノード追加',
                'addAnodeText': '答えノード追加',
                'addLabelText': 'ラベル追加',
                'removeNodeText': 'ノード削除',
                'zoomInText': '拡大',
                'zoomOutText': '縮小',
                'screenshotLabel': '【Screenshot】',
                'screenshotText': 'screenshot',
                'processCloseText': '閉じる',
                'processAddNodeText': 'ノード追加',
                'processStartEditEdgeText': 'エッジ追加',
                'processZoomInText': '拡大',
                'processZoomOutText': '縮小',
                'returnToCurrentText': '現在に戻る',
                'historyIndicatorText': '📅 過去の表示',
                'nodeCountLabel': '📊 現在のノード数: ',
                'nodeCountUnit': ' 個',
                'refreshNodeCountIcon': '🔄',
                'completedLabel': '完了',
                'inProgressLabel': '実行中',
                'pausedLabel': '中断',
                'notStartedLabel': '未着手',
                'navigatorGreetingHeader': 'こんにちは！',
                'navigatorGreetingSub': 'SRL整理マップへようこそ',
                'title_name':'自己調整学習支援システム',
                'weeklyGoalTooltip': '次のMTの１週間の目標',
                'weeklyGoalStartLabel': '開始日',
                'weeklyGoalEndLabel': '終了日',
                'addWeeklyGoalBtnText': '追加',
                'show-lessons-btn': '教訓一覧',
                'researchOverviewButtonText': '研究概要',
                'researchOverviewTitle': '研究概要',
                'researchOverviewDescription': 'このマップで扱う研究について記入してください。内容はいつでも編集できます。',
                'researchOverviewGoalLabel': '研究の目標',
                'researchOverviewGoalPlaceholder': '研究を通して明らかにしたいこと、目指す状態',
                'researchOverviewBackgroundLabel': '研究の背景',
                'researchOverviewBackgroundPlaceholder': '研究に取り組む理由、解決したい課題や状況',
                'researchOverviewContentLabel': '研究の内容',
                'researchOverviewContentPlaceholder': '対象、活動、方法など研究で行うこと',
                'researchOverviewSave': '保存',
                'researchOverviewCancel': '閉じる',
                'exportWeeklyGoalBtnText': '振り返る',
                'editWeeklyGoalBtnText': '編集',
                'deleteWeeklyGoalBtnText': '削除',
                'showQuestionsBtn': 'すべて',
                'inquiryAreaTitle': '【情報の表出化】',
                'mediumGoalTitle': '中目標（半年〜1年目標）',
                'addMediumGoalBtnText': '追加',
                'mediumGoalTextPlaceholder': '中目標を入力',
                // 新規追加
                'srlTabJournalText': 'SRLジャーナル一覧',
                'srlTabLessonsText': '教訓一覧',
                'srlLessonSubtabSrlText': 'ジャーナルカードから',
                'srlLessonSubtabMapText': '手段ノードから',
                'inquirySidebarTitleText': '問い一覧',
                'toggleInquirySidebarText': '問い一覧',
                'process_removeEdgeText': 'エッジ削除',
                'process_removeNodeText': 'ノード削除',
                'process_zoomInText': '拡大',
                'process_zoomOutText': '縮小',
                'means-tooltip-title': '活動プロセス',
                // goal_list.js用
                'weeklyGoalCardTitle': 'クリックすると、ここに含まれるすべての問いのSRL整理マップを同時に開くことができます',
                'openSrlMap': 'SRL整理マップを開けます',
                'dragToSort': 'ドラッグして並び替え',
                'reflectActivitySuffix': 'の活動を振り返る',
                'loading': '読み込み中...'
            },
            en: {
                'processMenuTitle': 'Node Actions',
                'processMenuStart': 'Start',
                'processMenuComplete': 'Complete',
                'processMenuPause': 'Pause',
                'processMenuReason': 'Add Reason',
                'processMenuDeadline': 'Set Priority',
                'processMenuCancel': 'Cancel',
                'reasonPurposeTitle': '[Reason/Purpose]',
                'rationalityTitle': '[Rationality]',
                'lang-label-ja': 'Japanese',
                'lang-label-en': 'English',
                'addWeeklyGoalBtn': 'Add SRL Journal',
                'addWeeklyGoalMenuLabel': 'Add Weekly Goal',
                'showThinkingProcessMapBtn': 'Goal Hierarchy Map',
                'sheetbtn': 'Back to Sheet Selection',
                'logout': 'Logout',
                'addQNodeText': 'Add Q Node',
                'addAnodeText': 'Add A Node',
                'addLabelText': 'Add Label',
                'removeNodeText': 'Delete Node',
                'zoomInText': 'Zoom +',
                'zoomOutText': 'Zoom -',
                'screenshotLabel': '[Screenshot]',
                'screenshotText': 'Screenshot',
                'processCloseText': 'Close',
                'processAddNodeText': 'Add Node',
                'processStartEditEdgeText': 'Add Edge',
                'processZoomInText': 'Zoom+',
                'processZoomOutText': 'Zoom-',
                'returnToCurrentText': 'Return to Current',
                'historyIndicatorText': '📅 Viewing historical map...',
                'nodeCountLabel': '📊 Node Count: ',
                'nodeCountUnit': '',
                'refreshNodeCountIcon': '🔄',
                'completedLabel': 'Completed',
                'inProgressLabel': 'In Progress',
                'pausedLabel': 'Paused',
                'notStartedLabel': 'Not Started',
                'navigatorGreetingHeader': 'Hello!',
                'navigatorGreetingSub': 'Welcome to the Goal Hierarchy Map',
                'title_name': 'Self-Regulated Learning Activation System',
                'weeklyGoalTooltip': 'Weekly Goal for the next MT',
                'weeklyGoalStartLabel': 'Start Date',
                'weeklyGoalEndLabel': 'End Date',
                'addWeeklyGoalBtnText': 'Add',
                'show-lessons-btn': 'Lesson learnt',
                'researchOverviewButtonText': 'Research Overview',
                'researchOverviewTitle': 'Research Overview',
                'researchOverviewDescription': 'Describe the research represented by this map. You can edit it at any time.',
                'researchOverviewGoalLabel': 'Research goal',
                'researchOverviewGoalPlaceholder': 'What you want to clarify or achieve through this research',
                'researchOverviewBackgroundLabel': 'Research background',
                'researchOverviewBackgroundPlaceholder': 'Why you are conducting this research and the problem or situation',
                'researchOverviewContentLabel': 'Research content',
                'researchOverviewContentPlaceholder': 'The participants, activities, and methods used in the research',
                'researchOverviewSave': 'Save',
                'researchOverviewCancel': 'Close',
                'exportWeeklyGoalBtnText': 'Reflection',
                'editWeeklyGoalBtnText': 'Edit',
                'deleteWeeklyGoalBtnText': 'Delete',
                'showQuestionsBtn': 'All',
                'inquiryAreaTitle': '[Information Expression]',
                'mediumGoalTitle': 'Medium Goal (6 months - 1 year)',
                'addMediumGoalBtnText': 'Add',
                'mediumGoalTextPlaceholder': 'Enter medium goal',
                // 新規追加
                'srlTabJournalText': 'SRL Journal List',
                'srlTabLessonsText': 'Lesson List',
                'srlLessonSubtabSrlText': 'From Journal Cards',
                'srlLessonSubtabMapText': 'From Means Nodes',
                'inquirySidebarTitleText': 'Inquiry List',
                'toggleInquirySidebarText': 'Inquiry List',
                'process_removeEdgeText': 'Delete Edge',
                'process_removeNodeText': 'Delete Node',
                'process_zoomInText': 'Zoom+',
                'process_zoomOutText': 'Zoom-',
                'means-tooltip-title': 'Activity Process',
                // goal_list.js用
                'weeklyGoalCardTitle': 'Click to open the SRL arrangement map for all inquiries in this card simultaneously',
                'openSrlMap': 'Open SRL Map',
                'dragToSort': 'Drag to sort',
                'reflectActivitySuffix': ' Reflection',
                'loading': 'Loading...'
            }
        };

        // 元の日本語テキストを退避しておくためのメモリ空間
        window.originalMindmapTexts = window.originalMindmapTexts || {};
        window.originalNetworkTexts = window.originalNetworkTexts || {};

        // 無料のGoogle翻訳エンドポイントを利用して英訳する関数
        async function translateText(text, targetLang) {
            if (!text || text.trim() === "") return text;
            try {
                // targetLangが'en'なら日本語から英語へ、それ以外なら英語から日本語へ
                const sourceLang = targetLang === 'en' ? 'ja' : 'en';
                const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=${sourceLang}&tl=${targetLang}&dt=t&q=${encodeURIComponent(text)}`;
                console.log(`[翻訳リクエスト送信] "${text}" (${sourceLang} -> ${targetLang})`);
                
                const response = await fetch(url);
                const data = await response.json();
                
                if (data && data[0]) {
                    const translated = data[0].map(item => item[0]).join('');
                    console.log(`[翻訳結果受信] "${text}" -> "${translated}"`);
                    return translated;
                }
                return text;
            } catch (e) {
                console.error("[翻訳APIエラー] 対象テキスト:", text, e);
                return text;
            }
        }

        // マインドマップ（jsMind）のノード翻訳
        async function toggleMindmapLanguage(lang) {
            console.log(`[toggleMindmapLanguage] 開始, 言語: ${lang}`);
            
            if (typeof _jm === 'undefined' || !_jm || !_jm.mind || !_jm.mind.nodes) {
                console.warn("[toggleMindmapLanguage] jsMindインスタンス（_jm）が未ロード、またはノードが存在しません。");
                return;
            }
            
            window.originalMindmapMetadata = window.originalMindmapMetadata || {};
            
            const nodes = _jm.mind.nodes;
            const promises = [];
            const nodeIds = [];
            
            console.log("[toggleMindmapLanguage] 対象ノード数:", Object.keys(nodes).length);
            
            // 1. 現在のDOM状態から正しいクラス名や属性をキャッシュに退避
            for (const id in nodes) {
                const node = nodes[id];
                const topic = typeof node.topic === 'string' ? node.topic : (node.topic ? String(node.topic) : "");
                
                // 元のテキストを退避
                if (!window.originalMindmapTexts[id]) {
                    window.originalMindmapTexts[id] = topic;
                    console.log(`[Cache] マインドマップテキスト退避: ID=${id}, Text="${topic}"`);
                }
                
                // 元のDOM属性を退避（初回のみ、または現在日本語でかつキャッシュがない場合）
                const el = document.querySelector(`jmnode[nodeid="${id}"]`);
                if (el && !window.originalMindmapMetadata[id]) {
                    window.originalMindmapMetadata[id] = {
                        className: el.className,
                        concept_id: el.getAttribute("concept_id"),
                        type: el.getAttribute("type"),
                        parent_id: el.getAttribute("parent_id")
                    };
                    console.log(`[Cache] マインドマップメタデータ退避: ID=${id}, Class="${el.className}"`);
                }
            }
            
            // 2. 翻訳テキストの取得 or 元テキストの適用
            for (const id in nodes) {
                if (lang === 'en') {
                    nodeIds.push(id);
                    promises.push(translateText(window.originalMindmapTexts[id], 'en'));
                } else {
                    console.log(`[Restore] 日本語復元: ID=${id}, Text="${window.originalMindmapTexts[id]}"`);
                    _jm.update_node(id, window.originalMindmapTexts[id]);
                    
                    // キャッシュされたメタデータの復元
                    const meta = window.originalMindmapMetadata[id];
                    if (meta) {
                        const newEl = document.querySelector(`jmnode[nodeid="${id}"]`);
                        if (newEl) {
                            if (meta.className) newEl.className = meta.className;
                            if (meta.concept_id) newEl.setAttribute("concept_id", meta.concept_id);
                            if (meta.type) newEl.setAttribute("type", meta.type);
                            if (meta.parent_id) newEl.setAttribute("parent_id", meta.parent_id);
                        }
                    }
                }
            }
            
            // 3. 英語への一括適用
            if (lang === 'en' && promises.length > 0) {
                try {
                    const results = await Promise.all(promises);
                    console.log("[toggleMindmapLanguage] 翻訳結果を一括適用します。");
                    for (let i = 0; i < nodeIds.length; i++) {
                        const id = nodeIds[i];
                        _jm.update_node(id, results[i]);
                        
                        // キャッシュされたメタデータの復元
                        const meta = window.originalMindmapMetadata[id];
                        if (meta) {
                            const newEl = document.querySelector(`jmnode[nodeid="${id}"]`);
                            if (newEl) {
                                if (meta.className) newEl.className = meta.className;
                                if (meta.concept_id) newEl.setAttribute("concept_id", meta.concept_id);
                                if (meta.type) newEl.setAttribute("type", meta.type);
                                if (meta.parent_id) newEl.setAttribute("parent_id", meta.parent_id);
                            }
                        }
                    }
                } catch (e) {
                    console.error("[toggleMindmapLanguage] 適用処理中にエラー発生:", e);
                }
            }
            
            // 4. コンパスアイコンなどの復活
            if (typeof addIconsToObjectNodes === 'function') {
                console.log("[toggleMindmapLanguage] アイコン追加処理を再実行します。");
                addIconsToObjectNodes();
            }
        }

        // 思考整理マップ（vis.js）のノード翻訳
        async function toggleNetworkLanguage(lang) {
            console.log(`[toggleNetworkLanguage] 開始, 言語: ${lang}`);
            
            if (typeof defaultThinkingProcess === 'undefined' || !defaultThinkingProcess || !defaultThinkingProcess.nodes) {
                console.warn("[toggleNetworkLanguage] vis.jsインスタンス（defaultThinkingProcess）が未ロードです。");
                return;
            }
            
            const nodes = defaultThinkingProcess.nodes.get();
            const promises = [];
            const updates = [];
            
            console.log("[toggleNetworkLanguage] 対象ノード数:", nodes.length);
            
            for (const node of nodes) {
                const id = node.id;
                const label = typeof node.label === 'string' ? node.label : (node.label ? String(node.label) : "");
                
                if (!window.originalNetworkTexts[id]) {
                    window.originalNetworkTexts[id] = label;
                    console.log(`[Cache] vis.jsノード退避: ID=${id}, Text="${label}"`);
                }
                
                if (lang === 'en') {
                    promises.push((async () => {
                        const translated = await translateText(window.originalNetworkTexts[id], 'en');
                        updates.push({ 
                            id: id, 
                            label: translated, 
                            color: node.color, 
                            font: node.font, 
                            borderWidth: node.borderWidth, 
                            borderWidthSelected: node.borderWidthSelected 
                        });
                    })());
                } else {
                    updates.push({ 
                        id: id, 
                        label: window.originalNetworkTexts[id], 
                        color: node.color, 
                        font: node.font, 
                        borderWidth: node.borderWidth, 
                        borderWidthSelected: node.borderWidthSelected 
                    });
                }
            }
            
            if (lang === 'en' && promises.length > 0) {
                try {
                    await Promise.all(promises);
                    console.log("[toggleNetworkLanguage] 翻訳結果を一括適用します。 Updates:", updates);
                    defaultThinkingProcess.nodes.update(updates);
                } catch (e) {
                    console.error("[toggleNetworkLanguage] 適用処理中にエラー発生:", e);
                }
            } else if (lang === 'ja' && updates.length > 0) {
                console.log("[toggleNetworkLanguage] 日本語に一括復元します。");
                defaultThinkingProcess.nodes.update(updates);
            }

            // 進捗ステータスツールバー（#t_Process_conmenu）の多言語化
            const conMenu = document.getElementById('t_Process_conmenu');
            if (conMenu) {
                const header = conMenu.querySelector('.seg-header');
                if (header) {
                    header.textContent = (lang === 'en') ? 'Progress Status' : '進捗ステータス';
                }
                const btn0 = document.getElementById('object_conmenu0');
                if (btn0) {
                    btn0.title = (lang === 'en') ? 'Not Started' : '未着手';
                    btn0.setAttribute('aria-label', (lang === 'en') ? 'Not Started' : '未着手');
                    const text = btn0.querySelector('.seg-text');
                    if (text) text.textContent = (lang === 'en') ? 'Not Started' : '未着手';
                }
                const btn1 = document.getElementById('object_conmenu1');
                if (btn1) {
                    btn1.title = (lang === 'en') ? 'In Progress' : '実行中';
                    btn1.setAttribute('aria-label', (lang === 'en') ? 'Start Working' : '作業開始');
                    const text = btn1.querySelector('.seg-text');
                    if (text) text.textContent = (lang === 'en') ? 'In Progress' : '実行中';
                }
                const btn3 = document.getElementById('object_conmenu3');
                if (btn3) {
                    btn3.title = (lang === 'en') ? 'Paused' : '中断';
                    btn3.setAttribute('aria-label', (lang === 'en') ? 'Pause Working' : '作業中断');
                    const text = btn3.querySelector('.seg-text');
                    if (text) text.textContent = (lang === 'en') ? 'Paused' : '中断';
                }
                const btn2 = document.getElementById('object_conmenu2');
                if (btn2) {
                    btn2.title = (lang === 'en') ? 'Completed' : '完了';
                    btn2.setAttribute('aria-label', (lang === 'en') ? 'Complete Working' : '作業完了');
                    const text = btn2.querySelector('.seg-text');
                    if (text) text.textContent = (lang === 'en') ? 'Completed' : '完了';
                }
            }
        }

        async function toggleWeeklyGoalsLanguage(lang) {
            console.log(`[toggleWeeklyGoalsLanguage] 開始, 言語: ${lang}`);
            const els = document.querySelectorAll('.goal-node-content');
            if (els.length === 0) return;
            
            window.originalGoalNodeTexts = window.originalGoalNodeTexts || {};
            const promises = [];
            
            els.forEach(el => {
                const nodeId = el.getAttribute('data-node-id') || el.innerText;
                const text = el.innerText.trim();
                
                if (!window.originalGoalNodeTexts[nodeId]) {
                    window.originalGoalNodeTexts[nodeId] = text;
                }
                
                if (lang === 'en') {
                    promises.push((async () => {
                        const translated = await translateText(window.originalGoalNodeTexts[nodeId], 'en');
                        el.innerText = translated;
                    })());
                } else {
                    el.innerText = window.originalGoalNodeTexts[nodeId];
                }
            });
            
            if (lang === 'en' && promises.length > 0) {
                try {
                    await Promise.all(promises);
                } catch (e) {
                    console.error("[toggleWeeklyGoalsLanguage] 適用中にエラー:", e);
                }
            }
        }
        window.toggleWeeklyGoalsLanguage = toggleWeeklyGoalsLanguage;

        function setLanguage(lang) {
            window.currentLang = lang;
            
            // langDictの翻訳を適用
            if (langDict[lang]) {
                Object.keys(langDict[lang]).forEach(function(id) {
                    var el = document.getElementById(id);
                    if (el) {
                        if (el.tagName === 'INPUT' && el.type === 'submit') {
                            el.value = langDict[lang][id];
                        } else {
                            el.textContent = langDict[lang][id];
                        }
                    }
                });
            }

            // 個別のプレースホルダー切り替え
            var questionSearchInput = document.getElementById('questionSearchInput');
            if (questionSearchInput) {
                questionSearchInput.placeholder = (lang === 'ja') ? '問いを絞り込む...' : 'Filter inquiries...';
            }
            var mediumGoalInput = document.getElementById('mediumGoalText');
            if (mediumGoalInput) {
                mediumGoalInput.placeholder = langDict[lang]['mediumGoalTextPlaceholder'];
            }
            var overviewPlaceholders = {
                researchOverviewGoal: 'researchOverviewGoalPlaceholder',
                researchOverviewBackground: 'researchOverviewBackgroundPlaceholder',
                researchOverviewContent: 'researchOverviewContentPlaceholder'
            };
            Object.keys(overviewPlaceholders).forEach(function(id) {
                var field = document.getElementById(id);
                if (field && langDict[lang][overviewPlaceholders[id]]) field.placeholder = langDict[lang][overviewPlaceholders[id]];
            });
            var overviewButton = document.getElementById('researchOverviewOpen');
            if (overviewButton) overviewButton.setAttribute('data-tooltip', lang === 'ja' ? '研究概要を閲覧・編集する' : 'View or edit the research overview');

            // 個別のtitle（ツールチップ）属性の切り替え
            var showQuestionsBtn = document.getElementById('showQuestionsBtn');
            if (showQuestionsBtn) {
                showQuestionsBtn.title = (lang === 'ja') ? 'すべての問いを表示' : 'Show all inquiries';
            }
            var addCycleBtn = document.getElementById('addCycleBtn');
            if (addCycleBtn) {
                addCycleBtn.title = (lang === 'ja') ? 'SRLジャーナルを追加できます' : 'Add SRL Journal';
            }
            var srlTabLessons = document.querySelector('[data-tab="lessons"]');
            if (srlTabLessons) {
                var subtabSrl = document.querySelector('[data-subtab="srl"]');
                if (subtabSrl) {
                    subtabSrl.title = (lang === 'ja') ? 'SRLジャーナルカードから生まれた教訓' : 'Lessons born from SRL Journal cards';
                }
                var subtabMap = document.querySelector('[data-subtab="map"]');
                if (subtabMap) {
                    subtabMap.title = (lang === 'ja') ? 'SRL整理マップの手段ノードから生まれた教訓' : 'Lessons born from means nodes in the SRL arrangement map';
                }
            }
            var processCloseMapBtn = document.querySelector('.btn-close-map');
            if (processCloseMapBtn) {
                processCloseMapBtn.title = (lang === 'ja') ? 'マップを閉じる' : 'Close map';
            }
            var processRemoveEdgeBtn = document.getElementById('process_removeEdge');
            if (processRemoveEdgeBtn) {
                processRemoveEdgeBtn.title = (lang === 'ja') ? 'エッジ削除' : 'Delete Edge';
            }
            var processRemoveNodeBtn = document.getElementById('process_removeNode');
            if (processRemoveNodeBtn) {
                processRemoveNodeBtn.title = (lang === 'ja') ? 'ノード削除' : 'Delete Node';
            }
            var processZoomInBtn = document.getElementById('process_ZoomIn');
            if (processZoomInBtn) {
                processZoomInBtn.title = (lang === 'ja') ? '拡大' : 'Zoom In';
            }
            var processZoomOutBtn = document.getElementById('process_ZoomOut');
            if (processZoomOutBtn) {
                processZoomOutBtn.title = (lang === 'ja') ? '縮小' : 'Zoom Out';
            }
            var timelinePrevBtn = document.getElementById('timeline_prev_btn');
            if (timelinePrevBtn) {
                timelinePrevBtn.title = (lang === 'ja') ? '前の活動日へジャンプ' : 'Jump to previous activity date';
            }
            var timelineNextBtn = document.getElementById('timeline_next_btn');
            if (timelineNextBtn) {
                timelineNextBtn.title = (lang === 'ja') ? '次の活動日へジャンプ' : 'Jump to next activity date';
            }
            var timelineLabel = document.getElementById('timeline_label');
            if (timelineLabel) {
                var txt = timelineLabel.textContent.trim();
                if (txt === '読み込み中...' || txt === 'Loading...') {
                    timelineLabel.textContent = (lang === 'ja') ? '読み込み中...' : 'Loading...';
                } else {
                    if (lang === 'en') {
                        txt = txt.replace(/\(活動:\s*(\d+)\s*件\)/g, '($1 activities)');
                    } else {
                        txt = txt.replace(/\((\d+)\s*activities\)/g, '(活動: $1件)');
                    }
                    timelineLabel.textContent = txt;
                }
            }
            
            // 動的な右クリックメニューラベルを再設定
            if (typeof window.updateAddWeeklyMenuLabel === 'function') {
                window.updateAddWeeklyMenuLabel();
            }

            console.log('言語切替完了: ' + (lang === 'ja' ? '日本語' : 'English'));
            
            // 問い一覧（testxml）も言語切替
            if (window.setInquiryLang) {
                window.setInquiryLang(lang);
            }
            if (window.updateFeedbackTooltipLang) {
                window.updateFeedbackTooltipLang();
            }
            if (window.updateLessonsTooltipLang) {
                window.updateLessonsTooltipLang();
            }
            
            // 週目標カード（ジャーナルカード）の再描画をキック
            if (window._goalListHelpers && typeof window._goalListHelpers.fetchWeeklyGoalsFromDB === 'function') {
                try {
                    window._goalListHelpers.fetchWeeklyGoalsFromDB();
                } catch(e) {
                    console.warn('[goal_list] fetchWeeklyGoalsFromDB failed during setLanguage', e);
                }
            }

            // ノード記述（マインドマップ、思考整理マップ、週目標カード内問いノード）の翻訳切替を実行
            toggleMindmapLanguage(lang);
            toggleNetworkLanguage(lang);
            toggleWeeklyGoalsLanguage(lang);
        }
        document.addEventListener('DOMContentLoaded', function() {
            var toggle = document.getElementById('language-toggle');
            setLanguage('ja');
            toggle.checked = false;
            toggle.addEventListener('change', function() {
                if (toggle.checked) {
                    setLanguage('en');
                } else {
                    setLanguage('ja');
                }
            });
        });
        </script>
        <!---        タイトルメニューStart                 -->
        <div id="main_title">
            <div class="header-container">
                <button id="srlSidebarToggle" class="header-logo-btn custom-tooltip" type="button" aria-controls="srlSidebar" aria-expanded="false" data-tooltip="ジャーナル一覧を開く">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-book-open">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                    </svg>
                </button>
                <button id="researchOverviewOpen" class="research-overview-open-btn custom-tooltip" type="button" aria-haspopup="dialog" aria-controls="researchOverviewModal" data-tooltip="研究概要を閲覧・編集する">
                    <span id="researchOverviewButtonText">研究概要</span>
                </button>
                <span class="title_name" id="title_name">自己調整学習支援システム</span>
                <a href="https://drive.google.com/file/d/1Oq5g2Mw64yr0Pr0MSerG9MG24ryikY0H/view?usp=drive_link" target="_blank" rel="noopener noreferrer" class="system-manual-link custom-tooltip" data-tooltip="システム手引書を開く（別タブで開きます）">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="icon-external-link">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                        <polyline points="15 3 21 3 21 9"></polyline>
                        <line x1="10" y1="14" x2="21" y2="3"></line>
                    </svg>
                </a>
                
                <div id="language-toggle-container" style="margin-left:auto; display:flex; align-items:center; gap:8px;">
                        <a href="https://kshci-lab.net/" target="_blank" rel="noopener noreferrer" style="display:flex; align-items:center;" class="custom-tooltip" data-tooltip="林・油谷研究室のHPへ飛ぶ（別タブで開きます）">
                            <img src="image/lab_logo.png" alt="知性モデリング研究室" style="height: 32px; object-fit: contain; margin-right: 8px;">
                        </a>
                        <div class="hamburger-menu">
                            <button class="settings-button custom-tooltip" type="button" aria-label="Settings" data-tooltip="設定を開く">
                                <svg class="settings-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" role="img" aria-hidden="true">
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                </svg>
                            </button>
                            <div class="dropdown-menu">
                                <div class="dropdown-item language-toggle-item" style="padding: 12px 20px; cursor:default; box-sizing:border-box;">
                                    <div style="display:flex; align-items:center; background:rgba(0,0,0,0.05); border-radius:8px; padding:4px; width:100%; box-sizing:border-box; position:relative;">
                                        <!-- Animated background for the active state -->
                                        <div id="lang-bg-slider" style="position:absolute; top:4px; bottom:4px; width:calc(50% - 4px); background:#ffffff; border-radius:6px; box-shadow:0 1px 3px rgba(0,0,0,0.1); transition: transform 0.2s cubic-bezier(0.4, 0.0, 0.2, 1); transform: translateX(0); box-sizing:border-box;"></div>
                                        
                                        <!-- Buttons -->
                                        <div role="button" tabindex="0" onclick="setLangToggle(false)" style="flex:1; z-index:1; padding:6px 0; margin:0; font-size:13px; font-weight:600; color:#0f172a; cursor:pointer; text-align:center; transition: color 0.2s; user-select:none; box-sizing:border-box; border:none; outline:none;">日本語</div>
                                        <div role="button" tabindex="0" onclick="setLangToggle(true)" style="flex:1; z-index:1; padding:6px 0; margin:0; font-size:13px; font-weight:600; color:#94a3b8; cursor:pointer; text-align:center; transition: color 0.2s; user-select:none; box-sizing:border-box; border:none; outline:none;">English</div>
                                        
                                        <!-- Keep the original toggle hidden to preserve the JS logic -->
                                        <input type="checkbox" id="language-toggle" style="display:none;" />
                                    </div>
                                    <script>
                                        function setLangToggle(isEnglish) {
                                            const toggle = document.getElementById('language-toggle');
                                            if (toggle.checked !== isEnglish) {
                                                toggle.checked = isEnglish;
                                                toggle.dispatchEvent(new Event('change'));
                                            }
                                        }
                                        
                                        document.addEventListener('DOMContentLoaded', function() {
                                            const toggle = document.getElementById('language-toggle');
                                            if (toggle) {
                                                toggle.addEventListener('change', function() {
                                                    const slider = document.getElementById('lang-bg-slider');
                                                    const jaBtn = slider.nextElementSibling;
                                                    const enBtn = jaBtn.nextElementSibling;
                                                    
                                                    if (this.checked) {
                                                        slider.style.transform = 'translateX(100%)';
                                                        enBtn.style.color = '#0f172a';
                                                        jaBtn.style.color = '#94a3b8';
                                                    } else {
                                                        slider.style.transform = 'translateX(0)';
                                                        jaBtn.style.color = '#0f172a';
                                                        enBtn.style.color = '#94a3b8';
                                                    }
                                                });
                                            }
                                        });
                                    </script>
                                </div>
                                <div class="dropdown-divider"></div>
                                <div class="dropdown-section">
                                    <span class="dropdown-section-title">画面切り替え</span>
                                    <div class="tab-navigation">
                                        <button class="dropdown-tab-item active" onclick="switchTab('tab01')">思考整理支援システム</button>
                                        <button class="dropdown-tab-item" onclick="switchTab('tab04')">過去のマインドマップ</button>
                                    </div>
                                </div>
                                <div class="dropdown-divider"></div>
                                <div class="dropdown-section">
                                    <span class="dropdown-section-title">モード選択</span>
                                    <form name="target_mode" action="" style="margin:0;">
                                        <select class="dropdown-select" name="Select1">
                                            <option>自己内対話モード</option>
                                            <option>資料構成作成モード</option>
                                            <option>資料作成モード</option>
                                            <option>議論内省マップモード</option>
                                        </select>
                                        <input type="button" class="dropdown-button" value="実行" onclick="ModeChangeButtonClick();" />
                                    </form>
                                </div>
                                <div class="dropdown-divider"></div>
                                <form name="return" method="POST" style="margin:0;">
                                    <button class="dropdown-item" type="submit" name="sheetbtn" id="sheetbtn" value="1" style="display:flex; align-items:center; gap:8px; padding:12px 20px;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                                        シート選択画面に戻る
                                    </button>
                                    <button class="dropdown-item logout-btn" type="submit" name="logout" id="logout" value="1" style="display:flex; align-items:center; gap:8px; padding:12px 20px;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                                        ログアウト
                                    </button>
                                </form>
                            </div>
                        </div>
                </div>
            </div>
            <!-- Hamburger menu icon -->
            <!-- <span id="hamburger_menu" style="display: inline-block; cursor: pointer; margin-right: 10px;">
                <span style="font-size: 22px;">&#9776;</span>
            </span> -->
            <!-- Memo button icon -->
            <!-- <button id="memo_button" title="メモ" style="background: none; border: none; padding: 0 6px; margin-left: 2px; font-size: 18px; cursor: pointer; color: #007cba; vertical-align: middle;" onclick="openMemoModal()">
                <span style="font-size: 18px;">&#9998;</span>
            </button> -->
            <!-- Memo Modal -->
            <!-- <div id="memo_modal" style="display:none; position:fixed; z-index:1001; background:white; border:2px solid #007cba; border-radius:8px; padding:16px; width:340px; box-shadow:0 6px 20px rgba(0,124,186,0.2); left:50%; top:50%; transform:translate(-50%,-50%);">
                <div style="font-weight:bold; color:#007cba; margin-bottom:10px; text-align:center;">📝 メモ</div>
                <textarea id="memo_textarea" rows="7" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; font-size:13px; resize:vertical; box-sizing:border-box;" placeholder="ここにメモを入力..."></textarea>
                <div style="display:flex; justify-content:space-between; gap:10px; margin-top:14px;">
                    <button onclick="saveMemo()" style="flex:1; padding:8px; background-color:#28a745; color:white; border:none; border-radius:5px; font-weight:bold; cursor:pointer; font-size:13px;">💾 保存</button>
                    <button onclick="closeMemoModal()" style="flex:1; padding:8px; background-color:#6c757d; color:white; border:none; border-radius:5px; font-weight:bold; cursor:pointer; font-size:13px;">❌ キャンセル</button>
                </div>
            </div> -->
        </div>
        <div id="researchOverviewModal" class="research-overview-backdrop" role="dialog" aria-modal="true" aria-labelledby="researchOverviewTitle" hidden>
            <section class="research-overview-dialog">
                <div class="research-overview-header">
                    <div>
                        <h2 id="researchOverviewTitle">研究概要</h2>
                        <p id="researchOverviewDescription">このマップで扱う研究について記入してください。内容はいつでも編集できます。</p>
                    </div>
                    <button id="researchOverviewClose" class="research-overview-x" type="button" aria-label="Close">×</button>
                </div>
                <form id="researchOverviewForm">
                    <label for="researchOverviewGoal" id="researchOverviewGoalLabel">研究の目標</label>
                    <textarea id="researchOverviewGoal" name="research_goal" rows="3" maxlength="20000" placeholder="研究を通して明らかにしたいこと、目指す状態"></textarea>
                    <label for="researchOverviewBackground" id="researchOverviewBackgroundLabel">研究の背景</label>
                    <textarea id="researchOverviewBackground" name="research_background" rows="4" maxlength="20000" placeholder="研究に取り組む理由、解決したい課題や状況"></textarea>
                    <label for="researchOverviewContent" id="researchOverviewContentLabel">研究の内容</label>
                    <textarea id="researchOverviewContent" name="research_content" rows="4" maxlength="20000" placeholder="対象、活動、方法など研究で行うこと"></textarea>
                    <div class="research-overview-footer">
                        <span id="researchOverviewStatus" role="status" aria-live="polite"></span>
                        <button id="researchOverviewCancel" class="research-overview-secondary" type="button">閉じる</button>
                        <button id="researchOverviewSave" class="research-overview-primary" type="submit">保存</button>
                    </div>
                </form>
            </section>
        </div>
        <!-- <form name="return" method="POST">
             <div id="session">
             <span class="session_php">
             <?php //echo("ユーザ名：");
             //echo($_SESSION["USERNAME"]);
             //echo("  　シート名：");
             //getMapname();?>
             </span>
             <span>
             <a href="" class="modal"><input type="button" id="js-show-popup" class="button9"  onclick="OperateDescription();" value="操作確認"></a>
             <input class="button7" type="button" onclick="save_node();" value="DBの接続確認">
             </span>
             </div>
             </form> -->
        <!---          タイトルメニューFinish              -->

        <!--      タブメニュー Start (ハンバーガーメニューに移動済み) -->
        <ul div class="tabnav" style="display: none;">
            <li class="active"><a href="#tab01">思考整理支援システム</a></li>
            <!-- <li><a href="#tab02">過去のマインドマップ</a></li>
                 <li class="active"><a href="#tab03" >リフレクション</a></li>
                 <li class="active"><a href="#record_tab" >履歴</a></li> -->
            <li class="active"><a href="#tab04">過去のマインドマップ</a></li>  <!--hatakeyama-->
        </ul>

        
        
        <!-- タブメニュー　Finish -->

        

        <!--メインメニュー　Start  -->
        <div class="tabcontent">
            <!-- 思考整理支援システム -->
            <div id="tab01">
                <div id="layout">
                    <div id ="system">
                        <div id="area">

                            <div id="jsmind_nav">
                                <button type="button" class="meeting-ai-log-launcher" id="meetingAiLogOpen">研究ミーティング資料</button>
                                <div class="main-map-toolbar-v3">
                                    <div class="toolbar-group">
                                        <button class="toolbar-btn" id="addQNodeBtn" onclick="add_Qnode();">
                                            <div class="icon-circle bg-sync-blue">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                            </div>
                                            <span class="toolbar-text" id="addQNodeText">問いノード追加</span>
                                        </button>

                                        <button class="toolbar-btn" id="addAnodeBtn" onclick="add_Anode();">
                                            <div class="icon-circle bg-sync-amber">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A5 5 0 0 0 8 8c0 1.3.5 2.6 1.5 3.5.8.8 1.3 1.5 1.5 2.5"/><line x1="9" y1="18" x2="15" y2="18"/><line x1="10" y1="22" x2="14" y2="22"/></svg>
                                            </div>
                                            <span class="toolbar-text" id="addAnodeText">答えノード追加</span>
                                        </button>

                                        <button class="toolbar-btn" id="addLabelBtn" onclick="add_Label('primary_label');">
                                            <div class="icon-circle bg-sync-green">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                                            </div>
                                            <span class="toolbar-text" id="addLabelText">ラベル追加</span>
                                        </button>
                                    </div>

                                    <div class="toolbar-divider"></div>

                                    <div class="toolbar-group">
                                        <button class="toolbar-btn" id="removeNodeBtn" onclick="remove_node();">
                                            <div class="icon-circle bg-sync-red">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                            </div>
                                            <span class="toolbar-text" id="removeNodeText">ノード削除</span>
                                        </button>
                                    </div>

                                    <div class="toolbar-divider"></div>

                                    <div class="toolbar-group">
                                        <button class="toolbar-btn" id="zoomInBtn" onclick="zoomIn();">
                                            <div class="icon-circle bg-sync-charcoal">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                            </div>
                                            <span class="toolbar-text" id="zoomInText">拡大</span>
                                        </button>

                                        <button class="toolbar-btn" id="zoomOutBtn" onclick="zoomOut();">
                                            <div class="icon-circle bg-sync-charcoal">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                            </div>
                                            <span class="toolbar-text" id="zoomOutText">縮小</span>
                                        </button>
                                    </div>

                                    <div class="toolbar-divider"></div>

                                    <div class="toolbar-group">
                                        <button class="toolbar-btn" id="toggleInquirySidebarBtn" type="button">
                                            <div class="icon-circle bg-sync-slate">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="3" cy="6" r="1"/><circle cx="3" cy="12" r="1"/><circle cx="3" cy="18" r="1"/></svg>
                                            </div>
                                            <span class="toolbar-text" id="toggleInquirySidebarText">問い一覧</span>
                                        </button>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 6px; flex: 1; flex-wrap: wrap;">
                                    <!-- <button class="button4" id="map-snapshot-button" onclick="MapSnapShot();RecordRelation();">
                                        マップver更新 
                                    </button> -->
                                    <!-- <span id="screenshotLabel">【Screenshot】</span> -->
                                    <!-- <button class="button4" id="screenshotBtn" onclick="screen_shot();"><span id="screenshotText">screenshot</span></button> -->
                                    <!-- 【Reason】
                                        <button class="button4" onclick="add_edit_reason();">
                                        修正理由の追加
                                        </button> -->
                                    <!-- 【Screenshot】
                                        <button class="button4" style="width:80px" onclick="screen_shot();">
                                        screenshot
                                        </button> -->
                                    <!-- <label><input type="checkbox" name="Difference" id="Difference" onClick="Difference();">以前のマップとの差分</label> -->
                                    
                                    <div id="comment_balloon2"class="comment two" hidden><!--hatakeyama -->
                                        <p>緑にハイライトされたノードは合理性を考えるべきノードです．<br/>このノードの考えを変えた際には，関連したノードも考え直す必要はないか考えてみましょう！</p>
                                    </div>
                                    <div id="comment_balloon3"class="comment three" hidden><!--hatakeyama-->
                                        <p>何度もバージョン更新を行っている重要なノードです．<br/>定期的に考えを確認しましょう！</p>
                                    </div>
                                    
                                    <!-- ここから清水さん１ -->
                                    <div id ="presen_menu">
                                        <!-- 【Slide】 -->
                                        <!-- <button class="button4" onclick="MakeSlide();">スライド追加</button> -->
                                        <!-- <button class="button4" onclick="MakeNewPage();">ページ追加</button> -->
                                        <!-- <button class="button4" onclick="AddImage();">画像追加</button> -->
                                        <!-- <input type="file" id="myFile" style="display: none">
                                            <button class="button4" onclick="selectImage()">画像追加</button> -->
                                        <!-- <button class="button4" type="submit" name="selectImage">画像追加</button> -->

                                        <button class="button4" onclick="NewContent_Append('問い')">問いノード追加</button>
                                        <button class="button4" onclick="NewContent_Append('答え')">答えノード追加</button>
                                        <button class="button4" onclick="add_Confirm();">マップ側へ反映</button>
                                        <button class="button4" onclick="Unreflected_node();">未反映ノード</button>
                                        <!-- <button class="button4" onclick="CheckNodeAllLogicRelation();">関係性の一覧</button> -->
                                        <button class="button4" onclick="DeleteLogicRelation();">関係性の解消</button>
                                        <!-- <button class="button4" onclick="AllItemVersionUpdate();">資料のバージョンを更新</button> -->
                                        <!-- <button class="button4" id="input_file" onclick="InputFile();">
                                            資料再現
                                            </button> -->
                                        <!-- <button class="button4" onclick="Get_SlideRank();Get_ContentRank();Get_SlideTitle();">
                                            スライド保存
                                            </button> -->
                                        <!-- 【Export】
                                            <button class="button4" onclick="OutputScenario();">
                                            test
                                            </button> -->
                                        <!-- <button class="button4" onclick="OutputFile()">
                                            test
                                            </button> -->
                                    </div>
                                </div>
                                    
                                <!-- presen_menu fin -->

                                <!--  <div id ="presen_menu"> -->
                                <!-- 【Slide】 -->
                                <!-- <button class="button4" onclick="MakeSlide();">
                                    スライド追加
                                    </button> -->
                                <!-- <button class="button4" onclick="MakeNewPage();">
                                    ページ追加
                                    </button> -->
                                <!-- <button class="button4" onclick="NewContent_Append('問い')">
                                    問いノード追加
                                    </button>
                                    <button class="button4" onclick="NewContent_Append('答え')">
                                    答えノード追加
                                    </button>
                                    <button class="button4" onclick="add_Confirm();">
                                    マップ側へ反映
                                    </button> -->
                                <!-- <button class="button4" id="input_file" onclick="InputFile();">
                                    資料再現
                                    </button> -->
                                <!-- <button class="button4" onclick="Get_SlideRank();Get_ContentRank();Get_SlideTitle();">
                                    スライド保存
                                    </button> -->
                                <!-- <button class="button4" onclick="Unreflected_node();">
                                    未反映ノード
                                    </button>
                                    <button class="button4" onclick="CheckAllLogicRelation();">
                                    関係性の一覧
                                    </button>
                                    <button class="button4" onclick="DeleteLogicRelation();">
                                    関係性の解消
                                    </button>-->
                                <!-- <button class="button4" onclick="recommend_xmlLoad();">
                                    test
                                    </button> -->
                                <!-- 【Export】
                                    <button class="button4" onclick="OutputScenario();">
                                    test
                                    </button> -->
                                    <!-- <button class="button4" onclick="OutputFile()">
                                    test
                                    </button> -->
                                <!--</div>  presen_menu fin-->
                            </div>
                            <!--jsmind_nav fin-->

                            <!-- <div class="Menu">Menu</div> -->
                            <div id="jsmind_container" oncontextmenu="return false;">
                                <div id="mindmap_conmenu">
                                    <ul>
                                        <!-- <li><a href="javascript:void(0);" onClick="SetPurpose()">スライドを作成する</a></li> -->
                                        <!-- <li><a href="javascript:void(0);" onClick="NodeAppend()">資料に追加する</a></li> -->
                                        <!--  -->
                                        
                                        <!-- <li>
                                            ノードの変更
                                        </li> 
                                        <li>
                                            <button class="button4" onclick="add_Qnode();">
                                                問いノードを追加
                                            </button>
                                        </li>
                                        <li>
                                            <button class="button4" onclick="add_Anode();">
                                                答えノードを追加
                                            </button>
                                        </li>
                                        <li>
                                            <button class="button4" onclick="remove_node();">
                                                ノードを削除
                                            </button>
                                        </li> -->
                                        <!-- <li>
                                            <button class="button4" onclick="NodeVersionUpdate(null);">
                                                ノードを更新
                                            </button>
                                        </li> -->
                                        <li>
                                            <button class="main-action-btn compact-btn" onclick="addWeeklyGoal();"><span id="addWeeklyGoalMenuLabel"></span></button>
                                        </li>
                                        <li>
                                            <button class="main-action-btn compact-btn" onclick="showThinkingProcessMap();"><span id="showThinkingProcessMapBtn">この問いノードのSRL整理マップを作成</span></button>
        <!-- Duplicate language dictionary removed to avoid redeclaration of `langDict`. Using the main `langDict` defined earlier. -->
        </script>
                                        </li>
                                       
                                        <!-- <li>
                                            ノードを資料へ追加
                                        </li> 
                                        <li>
                                            <button class="button4" onclick="ItemAddDocument()">
                                                項目として追加する
                                            </button>
                                        </li>
                                        <li>
                                            <button class="button4" onclick="NodeAppendLogic()">
                                                内容として追加する 
                                            </button>
                                        </li> -->
                                        <!-- <li>
                                            <button class="button4" onclick="VersionSpread();RecordRelation()">
                                                ノードの更新をマップ全体に波及させる
                                            </button>
                                        </li>hatakeyama -->
                                       
                                    </ul>
                                </div>
                            </div>
                            
                            <!-- リサイズハンドル（jsmind_containerとprocess_network_containerの間） -->
                            <div id="vertical-resize-handle" class="resize-handle-vertical"></div>
                            
                            <div id="document_area" oncontextmenu="return false;">
                                <div id="document_title">
                                    <div class="document_purpose">
                                        <textarea id="scenario_title" class="document_title_area" class="statement" onfocus='TextboxClick()' onblur='Edit_title(this);' placeholder="資料タイトル" style='width:90%;'></textarea>
                                    </div>
                                </div>
                            </div>
                            <!-- 20221208 shimizu　資料構成作成エリアで右クリックしたときに項目出現 -->
                            <div id="document_area_conmenu">
                                <ul>
                                    <li><a href="javascript:void(0);" onClick="LogicRelationChecker()">設定した関係を確認する</a></li>
                                </ul>
                                <!-- <ul>
                                    <li><a href="javascript:void(0);" onClick="ItemVersionUpdate()">バージョンを更新</a></li>
                                </ul> -->
                            </div>
                            
                            <div id="document_area_conmenu2" >
                                <select  id="Slides" class='cp_ipselect cp_sl05'>
                                </select><a id="SlideName">大枠</a><br>
                                <select id="Sentences" class='cp_ipselect cp_sl05'>
                                </select><a id="SelectNode">文章</a><br>
                                <input id="ImageOntologyDecide"type="button" value="決定" onclick="AddOntologyInfo();">
                                <input type="button" value="キャンセル" onclick="CancelButton_Click('document_area_conmenu2')">
                            </div>
                            
                            <div id="document_area_conmenu3" >
                                <div id="first_choice_node">
                                    <select id="first_logic_node" class='cp_ipselect cp_sl05'>
                                        <option value="主張">主張</option>
                                        <option value="論拠">論拠</option>
                                        <option value="根拠">根拠</option>
                                    </select>
                                    <select id="logic_intention1_node" class="cp_ipselect cp_sl04" >
                                    </select><a id="SelectContent1_node">スライドA</a><br>
                                </div>
                                <div id="second_choice_node">
                                    <select id="second_logic_node" class='cp_ipselect cp_sl05'>
                                    </select>
                                    <select id="logic_intention2_node" class="cp_ipselect cp_sl04">
                                    </select><a id="SelectContent2_node">スライドB</a><br>
                                </div>
                                <input id="DecideLogicRelationButton" type="button" value="決定" onclick="DecideNodeLogicRelation_Click();">
                                <input id="DecideLogicRelationButton" type="button" value="キャンセル" onclick="CancelButton_Click('document_area_conmenu3')">
                            </div>
                            
                            <div id="document_area_conmenu4" >
                                <div id="first_choice">
                                    <select id="first_logic" class='cp_ipselect cp_sl05'>
                                        <option value="主張">主張</option>
                                        <option value="論拠">論拠</option>
                                        <option value="根拠">根拠</option>
                                    </select>
                                    <select id="logic_intention1" class="cp_ipselect cp_sl04" >
                                    </select><a id="SelectContent1">A</a><br>
                                </div>
                                <div id="second_choice">
                                    <select id="second_logic" class='cp_ipselect cp_sl05'>
                                    </select>
                                    <select id="logic_intention2" class="cp_ipselect cp_sl04">
                                    </select><a id="SelectContent2">B</a><br>
                                </div>
                                <input id="DecideLogicRelationButton" type="button" value="決定" onclick="DecideSlideLogicRelation_Click();">
                                <input id="DecideLogicRelationButton" type="button" value="キャンセル" onclick="CancelButton_Click('document_area_conmenu4')">
                            </div>
                            <!--  ここから大槻修正　-->
                            <div id="network_container" oncontextmenu="return false;" >
                                <div id="utterance_area">
                                    <div id="rclick2">
                                        <div id="timedisplay"></div>
                                        <div id="rclick"></div>
                                    </div>
                                    <div id="utterance_area2">
                                    </div>
                                </div>
                                <div id="mynetwork2">
                                    <div id="buttoncluster">
                                        <input type="button" class="meeting_reflectin_network_button"
                                            id="mrnb_addNode" value="要約ノード追加" />
                                        <input type="button" class="meeting_reflectin_network_button"
                                            id="mrnb_removeNode" value="ノード削除" />
                                        <input type="button" class="meeting_reflectin_network_button"
                                            id="mrnb_startEditEdge" value="エッジ追加" />
                                        <input type="button" class="meeting_reflectin_network_button"
                                            id="mrnb_removeEdge" value="エッジ削除" />
                                        <input type="button" class="meeting_reflectin_network_button"
                                            id="mrnb_ZoomIn" value="拡大" />
                                        <input type="button" class="meeting_reflectin_network_button"
                                            id="mrnb_ZoomOut" value="縮小" />
                                    </div>
                                    <div id="network_conmenu">
                                        <ul>
                                            <li><a href="javascript:void(0);" id="net_conmenu1">概念をつける</a></li>
                                            <li><a href="javascript:void(0);" id="net_conmenu2">マインドマップと対応付ける</a></li>
                                            <li><a href="javascript:void(0);" id="net_conmenu3" style="display:none">採用/棄却をつける</a></li>
                                            <li><a href="javascript:void(0);" id="net_conmenu4">キャンセル</a></li>
                                        </ul>
                                    </div>
                                    <div id="labelselect">
                                        <select id="selectionlist" size="3">
                                            <!-- いるやつあれば追加やけど未実装（研究活動オントロジー読み込みかな？） -->
                                        </select>
                                        <input type="button" value="選択完了" id="ontology_select">
                                    </div>
                                    <div id="recruitselect">
                                        <select id="recruitselectionlist">
                                            <option value="採用">採用</option>
                                            <option value="棄却">棄却</option>
                                        </select>
                                        <input type="button" value="選択完了" id="recruit_select">
                                    </div>
                                    <div id="mynetwork"></div>
                                </div>
                            </div>
                            <!--  ここから大槻修正　-->
                            
                            <!--  ここまで大槻修正　-->

                            <!-- 思考過程表出化マップ　By川 -->
                            <div id="process_network_container" oncontextmenu="return false;" style="display: none; position: relative;">
                                <button class="btn-close-map" title="マップを閉じる" onclick="document.getElementById('process_network_container').style.display='none';">×</button>
                                <div id="myProcessnetwork2">
                                    <!-- ボタンとシークバーを横並びに配置 -->
                                    <div class="control-panel">
                                        <div id="buttoncluster" class="main-map-toolbar-v3">
                                            <!-- エッジ削除・ノード削除グループ -->
                                            <div class="toolbar-group">
                                                <button class="toolbar-btn" id="process_removeEdge" title="エッジ削除">
                                                    <div class="icon-circle bg-sync-red">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/></svg>
                                                    </div>
                                                    <span class="toolbar-text" id="process_removeEdgeText">エッジ削除</span>
                                                </button>

                                                <button class="toolbar-btn" id="process_removeNode" title="ノード削除">
                                                    <div class="icon-circle bg-sync-red">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                                    </div>
                                                    <span class="toolbar-text" id="process_removeNodeText">ノード削除</span>
                                                </button>
                                            </div>
                                            
                                            <div class="toolbar-divider"></div>
                                            
                                            <!-- 履歴グループ (コメントアウト中)
                                            <div class="toolbar-group">
                                                <button class="toolbar-btn" id="process_undo" title="元に戻す (Ctrl+Z)" disabled>
                                                    <div class="icon-circle bg-sync-slate">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7v6h6"/><path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"/></svg>
                                                    </div>
                                                    <span class="toolbar-text">戻す</span>
                                                </button>
                                                
                                                <button class="toolbar-btn" id="process_redo" title="やり直す (Ctrl+Y)" disabled>
                                                    <div class="icon-circle bg-sync-slate">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 7v6h-6"/><path d="M3 17a9 9 0 0 1 9-9 9 9 0 0 1 6 2.3l3 2.7"/></svg>
                                                    </div>
                                                    <span class="toolbar-text">進む</span>
                                                </button>
                                            </div>
                                            -->
                                            
                                            <!--
                                            <div class="toolbar-divider"></div>
                                            -->
                                            
                                            <!-- ズームグループ -->
                                            <div class="toolbar-group">
                                                <button class="toolbar-btn" id="process_ZoomIn" title="拡大">
                                                    <div class="icon-circle bg-sync-charcoal">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                                    </div>
                                                    <span class="toolbar-text" id="process_zoomInText">拡大</span>
                                                </button>
                                                
                                                <button class="toolbar-btn" id="process_ZoomOut" title="縮小">
                                                    <div class="icon-circle bg-sync-charcoal">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                                    </div>
                                                    <span class="toolbar-text" id="process_zoomOutText">縮小</span>
                                                </button>
                                            </div>
                                        </div>
                                        <!-- シークバーを隣に配置（横幅いっぱい使用） -->
                                        <div id="timeline_container" style="position: relative; padding-top: 10px; padding-bottom: 5px; display: flex; align-items: center; gap: 0;">
                                            <div id="timeline_track_wrapper" style="position: relative; flex: 1; min-width: 0; overflow: hidden; padding-top: 25px;">
                                                <div style="position: absolute; top: 0; left: 0; display: flex; align-items: center; z-index: 30;">
                                                    <button id="timeline_prev_btn" class="timeline-nav-btn" title="前の活動日へジャンプ" style="margin-right: 4px;">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                                                    </button>
                                                    <span id="timeline_label" style="white-space: nowrap; font-size: 11px; color: #475569; pointer-events: none; font-weight: 600;">読み込み中...</span>
                                                    <button id="timeline_next_btn" class="timeline-nav-btn" title="次の活動日へジャンプ" style="margin-left: 4px;">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                                                    </button>
                                                </div>
                                                <!-- 活動バーチャートコンテナ（クリック可能） -->
                                                <div id="timeline_barchart" style="display: flex; align-items: flex-end; height: 40px; gap: 0; cursor: pointer; width: 100%; box-sizing: border-box;"></div>
                                            </div>
                                        </div>
                                        
                                        <!-- 過去の表示インジケーター（タイムラインのすぐ下） -->
                                        <div style="text-align: right; margin-top: 2px; margin-bottom: 5px;">
                                            <span id="history_indicator" style="display: none; color: #ef4444; font-weight: bold; font-size: 12px; z-index: 30; padding: 2px 6px; background: rgba(239, 68, 68, 0.1); border-radius: 4px;"><span id="historyIndicatorText">📅 過去マップ表示中・・・</span></span>
                                        </div>
                                    </div>

                                        <div id="myProcessnetwork"></div>
                                        
                                    <!-- 内省タグ用カスタムツールチップ -->
                                    <div id="reflection-tooltip" class="reflection-tooltip">
                                        <div class="reflection-section success">
                                            <span class="reflection-icon">😊</span>
                                            <span class="reflection-text" id="reflection-success-content"></span>
                                        </div>
                                        <div class="reflection-reason success-reason" id="reflection-success-reason"></div>
                                        <div class="reflection-section failure">
                                            <span class="reflection-icon">😢</span>
                                            <span class="reflection-text" id="reflection-failure-content"></span>
                                        </div>
                                        <div class="reflection-reason failure-reason" id="reflection-failure-reason"></div>
                                        <div class="reflection-when-applicable" id="reflection-when-applicable"></div>
                                        <div class="reflection-lesson-content" id="reflection-lesson-content"></div>
                                    </div>
                                    
                                    <!-- 手段ノード用カスタムツールチップ -->
                                    <div id="means-tooltip" class="reflection-tooltip means-tooltip-custom">
                                        <div class="reflection-section" style="margin-bottom: 0;">
                                            <span class="reflection-text" id="means-tooltip-title" style="color: #888; font-size: 11px;">活動プロセス</span>
                                        </div>
                                        <div class="reflection-reason" id="means-process-content" style="white-space: pre-wrap; font-size: 12px; line-height: 1.4; color: #555; padding-left: 4px;">
                                            <!-- ここに履歴が挿入されます -->
                                        </div>
                                    </div>
                                        
                                    <div id="t_Process_conmenu" class="floating-status-toolbar segmented" role="menu" aria-label="進捗記録メニュー" style="display:none; position:fixed; z-index:999999;">
                                        <div class="seg-header">進捗ステータス</div>
                                        <div class="ai-suggestion-control">
                                            <button type="button" id="ask_ai_suggestion" class="ai-suggestion-button">生成AIに聞く</button>
                                        </div>
                                        <div class="status-btn-group seg-group">
                                            <button type="button" id="object_conmenu0" class="seg-btn" title="未着手" aria-label="未着手">
                                                <svg class="status-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <circle cx="12" cy="12" r="10"></circle>
                                                </svg>
                                                <span class="seg-text">未着手</span>
                                            </button>
                                            <button type="button" id="object_conmenu1" class="seg-btn" title="実行中" aria-label="作業開始">
                                                <svg class="status-icon play-icon" viewBox="0 0 24 24" fill="currentColor" stroke="none">
                                                    <polygon points="5 3 19 12 5 21 5 3"></polygon>
                                                </svg>
                                                <span class="seg-text">実行中</span>
                                            </button>
                                            <button type="button" id="object_conmenu3" class="seg-btn" title="中断" aria-label="作業中断">
                                                <svg class="status-icon pause-icon" viewBox="0 0 24 24" fill="currentColor" stroke="none">
                                                    <rect x="6" y="4" width="4" height="16"></rect>
                                                    <rect x="14" y="4" width="4" height="16"></rect>
                                                </svg>
                                                <span class="seg-text">中断</span>
                                            </button>
                                            <button type="button" id="object_conmenu2" class="seg-btn" title="完了" aria-label="作業完了">
                                                <svg class="status-icon check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                <span class="seg-text">完了</span>
                                            </button>
                                        </div>
                                    </div>
                                    <div id="feedbackTooltip" style="position:absolute; display:none; z-index:1000;"></div>
                                    <div id="labelselect">
                                        <select id="selectionlist" size="3">
                                            <!-- いるやつあれば追加やけど未実装（研究活動オントロジー読み込みかな？） -->
                                        </select>
                                        <input type="button" value="選択完了" id="p_ontology_select">
                                    </div>
                                    <div id="recruitselect">
                                        <select id="recruitselectionlist">
                                            <option value="採用">採用</option>
                                            <option value="棄却">棄却</option>
                                        </select>
                                        <input type="button" value="選択完了" id="p_recruit_select">
                                    </div>
                                    <div id="t_Process_labelselect" style="display:none; position:absolute; z-index:1000; background:white; border:1px solid #ccc; padding:10px;">
                                        <select id="t_Process_selectionlist" size="3">
                                            <!-- いるやつあれば追加やけど未実装（研究活動オントロジー読み込みかな？） -->
                                        </select>
                                        <input type="button" value="選択完了" id="t_p_ontology_select">
                                    </div>
                                    <div id="t_Process_recruitselect" style="display:none; position:absolute; z-index:1000; background:white; border:1px solid #ccc; padding:10px;">
                                        <select id="t_Process_recruitselectionlist">
                                            <option value="採用">採用</option>
                                            <option value="棄却">棄却</option>
                                        </select>
                                        <input type="button" value="選択完了" id="t_p_recruit_select">
                                    </div>
                                    <div id="t_Process_reasonselect" style="display:none; position:fixed; z-index:9999; background:#fff; padding:0; width:400px; box-sizing:border-box; border-radius:16px; box-shadow: 0 8px 32px rgba(0,0,0,0.18); border: none; overflow: hidden;">
                                        <!-- ヘッダー部分 -->
                                        <div style="background: linear-gradient(135deg, #f97316 0%, #fb923c 100%); padding: 16px 20px; display: flex; align-items: center; gap: 10px;">
                                            <span style="font-size: 20px;">💡</span>
                                            <span style="color: #fff; font-weight: 700; font-size: 15px;">理由を記述</span>
                                        </div>
                                        <!-- コンテンツ部分 -->
                                        <div style="padding: 20px;">
                                            <label for="t_Process_reasontext" style="display: block; font-size: 13px; color: #6b7280; margin-bottom: 8px; font-weight: 500;">なぜそれを取り組もうとしたか？</label>
                                            <textarea id="t_Process_reasontext" rows="4" style="width:100%; box-sizing:border-box; font-family:inherit; font-size: 14px; padding: 12px; border: 2px solid #e5e7eb; border-radius: 10px; resize: vertical; transition: border-color 0.2s ease; outline: none;" placeholder="理由を入力してください..." onfocus="this.style.borderColor='#f97316'" onblur="this.style.borderColor='#e5e7eb'"></textarea>
                                            <!-- ボタン部分 -->
                                            <div style="display: flex; gap: 10px; margin-top: 16px; justify-content: flex-end;">
                                                <button type="button" id="t_p_reason_cancel" style="padding: 10px 20px; font-size: 14px; font-weight: 600; border: 2px solid #e5e7eb; border-radius: 8px; background: #fff; color: #6b7280; cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='#fff'">キャンセル</button>
                                                <button type="button" id="t_p_reason_select" style="padding: 10px 24px; font-size: 14px; font-weight: 600; border: none; border-radius: 8px; background: linear-gradient(135deg, #f97316 0%, #fb923c 100%); color: #fff; cursor: pointer; transition: all 0.2s ease; box-shadow: 0 2px 8px rgba(249,115,22,0.3);" onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 4px 12px rgba(249,115,22,0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(249,115,22,0.3)'">決定</button>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="modal-add-action" class="modal-add-action modal-add-action-v4" style="display:none; position:fixed; z-index:10000; width:600px;">
                                        <button type="button" id="unified-action-cancel" class="btn-close-map" title="キャンセル">×</button>

                                        <div class="sentence-block-v5" style="margin-bottom: 20px;">
                                            <label id="action-name-label" for="action-name">
                                                「<span id="parent-node-text"></span>」を実行するためにどのような手段を行いますか？
                                            </label>
                                            <textarea id="action-name" placeholder="「今日から着手できる」くらい具体的な行動に落とし込んでみましょう。&#10;例：関連論文〇〇を読み、現在の課題をノートに箇条書きでまとめる&#10;例：テスト用のスクリプトを作成し、APIからデータが取れるか検証する" rows="3" autofocus></textarea>
                                        </div>

                                        <div class="sentence-block-v5" style="margin-bottom: 16px;">
                                            <label for="action-reason">なぜその手段を行うことが良いと考えましたか？（任意）</label>
                                            <textarea id="action-reason" placeholder="その行動によって「何がわかるか」「なぜ今それが必要か」を言語化してみましょう。&#10;例：既存研究との差分（新規性）を明確にしないと、次の設計に進めないため&#10;例：まずは最小限の実装で動作確認し、後戻りのリスクを減らすため" rows="4" style="width: 100%; padding: 10px 14px; font-size: 14px; border: 1px solid #cbd5e1; border-radius: 6px; resize: vertical; box-sizing: border-box;"></textarea>
                                        </div>

                                        <!-- ボタン部分 -->
                                        <div class="modal-actions-v4">
                                            <button type="button" id="unified-action-submit" class="btn-submit modal-add-action-v3-submit-btn">手段追加</button>
                                        </div>
                                    </div>

                                    <div id="t_Process_timeselect" style="display:none; position:absolute; z-index:1000; background:white; border:3px solid #2e8b57; padding:10px; width:300px; box-sizing:border-box; border-radius:6px;">
                                        <label for="t_Process_timetext">完了予定:</label><br>
                                        <select id="t_Process_timetext" style="width: 200px;">
                                            <option value="">選択してください</option>
                                            <option value="今日中">今日中</option>
                                            <option value="明日まで">明日まで</option>
                                            <option value="3日後">3日後</option>
                                            <option value="1週間後">1週間後</option>
                                            <option value="2週間後">2週間後</option>
                                            <option value="1ヶ月後">1ヶ月後</option>
                                            <option value="2ヶ月後">2ヶ月後</option>
                                            <option value="3ヶ月後">3ヶ月後</option>
                                            <option value="半年後">半年後</option>
                                            <option value="1年後">1年後</option>
                                            <option value="未定">未定</option>
                                        </select><br><br>
                                        <input type="button" value="決定" id="t_p_time_select">
                                        <input type="button" value="キャンセル" id="t_p_time_cancel">
                                    </div>
                                    
                                    <!-- SMART目標設定フォーム -->
                                    <div id="smart_goal_form" style="display:none; position:fixed; z-index:1000; background:white; border:2px solid #007bff; border-radius: 8px; padding: 16px; width: 480px; box-shadow: 0 6px 20px rgba(0,123,255,0.3); left: 50%; top: 50%; transform: translate(-50%, -50%);">
                                        <div id="smart_goal_header" style="background: linear-gradient(135deg, #007bff, #0056b3); color: white; padding: 12px; margin: -16px -16px 16px -16px; border-radius: 8px 8px 0 0; font-weight: bold; text-align: center; font-size: 16px; cursor: move; user-select: none;">
                                            🎯 SMART目標設定
                                        </div>
                                        
                                        <div style="margin-bottom: 12px;">
                                            <label style="font-weight: bold; color: #007bff; display: block; margin-bottom: 4px; font-size: 13px;">
                                                📝 Specific（具体的）
                                            </label>
                                            <textarea id="smart_specific" rows="2" placeholder="何を、どのように達成するか具体的に記述してください（例：英語の論文を1日5ページずつ読み進める）" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px; resize: vertical; box-sizing: border-box;"></textarea>
                                        </div>
                                        
                                        <div style="margin-bottom: 12px;">
                                            <label style="font-weight: bold; color: #28a745; display: block; margin-bottom: 4px; font-size: 13px;">
                                                📊 Measurable（測定可能）
                                            </label>
                                            <input type="text" id="smart_measurable" placeholder="例：80点以上、10個の単語、3時間、5ページなど" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px; box-sizing: border-box;">
                                        </div>
                                        
                                        <div style="display: flex; gap: 12px; margin-bottom: 12px;">
                                            <div style="flex: 1;">
                                                <label style="font-weight: bold; color: #17a2b8; display: block; margin-bottom: 4px; font-size: 13px;">
                                                    ✅ Achievable（達成可能性）
                                                </label>
                                                <select id="smart_achievable" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px;">
                                                    <option value="">選択してください</option>
                                                    <option value="easy">簡単（80%以上の確率）</option>
                                                    <option value="moderate">適度（60-80%の確率）</option>
                                                    <option value="challenging">挑戦的（40-60%の確率）</option>
                                                    <option value="stretch">ストレッチ（20-40%の確率）</option>
                                                </select>
                                            </div>
                                            <div style="flex: 1;">
                                                <label style="font-weight: bold; color: #6f42c1; display: block; margin-bottom: 4px; font-size: 13px;">
                                                    🎯 Relevant（関連性）
                                                </label>
                                                <input type="text" id="smart_relevant" placeholder="最終目標との関連性" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px;">
                                            </div>
                                        </div>
                                        
                                        <div style="display: flex; gap: 12px; margin-bottom: 16px;">
                                            <div style="flex: 1;">
                                                <label style="font-weight: bold; color: #fd7e14; display: block; margin-bottom: 4px; font-size: 13px;">
                                                    ⏰ Time-bound（期限）
                                                </label>
                                                <input type="datetime-local" id="smart_deadline" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px;">
                                            </div>
                                            <div style="flex: 1;">
                                                <label style="font-weight: bold; color: #fd7e14; display: block; margin-bottom: 4px; font-size: 13px;">
                                                    📈 進捗確認頻度
                                                </label>
                                                <select id="smart_check_frequency" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px;">
                                                    <option value="">選択してください</option>
                                                    <option value="daily">毎日</option>
                                                    <option value="weekly">週1回</option>
                                                    <option value="biweekly">2週間に1回</option>
                                                    <option value="monthly">月1回</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <!-- 新しく追加：振り返り機能 -->
                                        <div style="border-top: 2px solid #e9ecef; padding-top: 16px; margin-bottom: 16px;">
                                            <div style="font-weight: bold; color: #dc3545; margin-bottom: 12px; font-size: 14px;">
                                                🔍 振り返り・自己評価項目
                                            </div>
                                            
                                            <div style="margin-bottom: 12px;">
                                                <label style="font-weight: bold; color: #dc3545; display: block; margin-bottom: 4px; font-size: 12px;">
                                                    📋 成果評価基準（手段実行≠成功の認識）
                                                </label>
                                                <textarea id="smart_success_criteria" rows="2" placeholder="「計画通りにやった」だけでなく「何が達成できたか」を評価する基準を設定（例：単語帳を3周した→実際にテストで何点取れたか、何個の単語を正確に覚えたか）" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 11px; resize: vertical; box-sizing: border-box;"></textarea>
                                            </div>
                                            
                                            <div style="display: flex; gap: 12px; margin-bottom: 12px;">
                                                <div style="flex: 1;">
                                                    <label style="font-weight: bold; color: #ffc107; display: block; margin-bottom: 4px; font-size: 12px;">
                                                        🔔 中間確認ポイント
                                                    </label>
                                                    <textarea id="smart_monitoring_points" rows="2" placeholder="実行中に確認すべき点（例：集中が続かない、理解が進まない、予想より難しい等の違和感に気づく）" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 11px; resize: vertical; box-sizing: border-box;"></textarea>
                                                </div>
                                                <div style="flex: 1;">
                                                    <label style="font-weight: bold; color: #17a2b8; display: block; margin-bottom: 4px; font-size: 12px;">
                                                        🔄 調整基準
                                                    </label>
                                                    <textarea id="smart_adjustment_criteria" rows="2" placeholder="どうなったら計画を変更するか（例：3日続けても理解度が向上しない、予定時間の2倍かかる等）" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 11px; resize: vertical; box-sizing: border-box;"></textarea>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div style="display: flex; justify-content: space-between; gap: 12px;">
                                            <button id="smart_goal_save" style="flex: 1; padding: 10px; background-color: #28a745; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; font-size: 13px; transition: background-color 0.2s;">
                                                💾 SMART目標を設定
                                            </button>
                                            <button id="smart_goal_cancel" style="flex: 1; padding: 10px; background-color: #6c757d; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; font-size: 13px; transition: background-color 0.2s;">
                                                ❌ キャンセル
                                            </button>
                                        </div>
                                    </div>
                                    <div id="t_Process_reflectionselect" style="display:none; position:absolute; z-index:1000; background:white; border:1px solid #ccc; padding:10px; width:400px;">
                                        <h4>内省を記述する</h4>
                                        <label for="t_Process_actionReason">行動意図：なぜこの手段を実行しましたか？</label><br>
                                        <textarea id="t_Process_actionReason" rows="3" cols="50" placeholder="例：実験対象者を選定するための参考基準を得るため．"></textarea><br><br>
                                        
                                        <label for="t_Process_completionReason">完了基準：なぜ完了と判断しましたか？</label><br>
                                        <textarea id="t_Process_completionReason" rows="3" cols="50" placeholder="例：必要な研究事例（5つ）を確認し，比較表を作成できたから．"></textarea><br><br>
                                        
                                        <label for="t_Process_challengesLearnings">経験の活用：困難や学びはありますか？</label><br>
                                        <textarea id="t_Process_challengesLearnings" rows="4" cols="50" placeholder="例：他の研究事例を調べる過程で混乱が生じた．関連論文を追加調査し共通点を抽出した．"></textarea><br><br>
                                        
                                        <input type="button" value="決定" id="t_p_reflection_select">
                                        <input type="button" value="キャンセル" id="t_p_reflection_cancel">
                                    </div>
                                    
                                    <!-- 振り返りリマインダーモーダル -->
                                    <div id="reflection_reminder_modal" style="display:none; position:fixed; z-index:1001; background:white; border:2px solid #dc3545; border-radius: 8px; padding: 16px; width: 500px; box-shadow: 0 6px 20px rgba(220,53,69,0.3); left: 50%; top: 50%; transform: translate(-50%, -50%);">
                                        <div style="background: linear-gradient(135deg, #dc3545, #c82333); color: white; padding: 12px; margin: -16px -16px 16px -16px; border-radius: 8px 8px 0 0; font-weight: bold; text-align: center; font-size: 16px;">
                                            🔍 振り返りリマインダー
                                        </div>
                                        
                                        <div id="reflection_content" style="margin-bottom: 16px; font-size: 13px; line-height: 1.5;">
                                            <!-- 動的にコンテンツが入る -->
                                        </div>
                                        
                                        <div style="display: flex; justify-content: center; gap: 12px;">
                                            <button onclick="closeReflectionReminder()" style="flex: 1; padding: 10px; background-color: #6c757d; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; font-size: 13px;">
                                                閉じる
                                            </button>
                                        </div>
                                    </div>

                                    <!-- 個別目標の振り返りモーダル -->
                                    <div id="goal_reflection_modal" style="display:none; position:fixed; z-index:1001; background:white; border:2px solid #ffc107; border-radius: 8px; padding: 16px; width: 520px; box-shadow: 0 6px 20px rgba(255,193,7,0.3); left: 50%; top: 50%; transform: translate(-50%, -50%);">
                                        <div style="background: linear-gradient(135deg, #ffc107, #e0a800); color: #212529; padding: 12px; margin: -16px -16px 16px -16px; border-radius: 8px 8px 0 0; font-weight: bold; text-align: center; font-size: 16px;">
                                            📊 目標振り返り
                                        </div>
                                        
                                        <div id="goal_reflection_title" style="font-weight: bold; margin-bottom: 12px; color: #495057;">
                                            <!-- 目標タイトルが入る -->
                                        </div>
                                        
                                        <div style="margin-bottom: 12px;">
                                            <label style="font-weight: bold; color: #dc3545; display: block; margin-bottom: 4px; font-size: 12px;">
                                                📋 実際の成果（数値・具体的結果）
                                            </label>
                                            <textarea id="reflection_actual_result" rows="2" placeholder="計画通りにやっただけでなく、実際に何が達成できたかを記録してください" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px; resize: vertical; box-sizing: border-box;"></textarea>
                                        </div>
                                        
                                        <div style="margin-bottom: 12px;">
                                            <label style="font-weight: bold; color: #ffc107; display: block; margin-bottom: 4px; font-size: 12px;">
                                                🤔 気づいた違和感・課題
                                            </label>
                                            <textarea id="reflection_issues" rows="2" placeholder="実行中に感じた違和感、予想と異なった点、うまくいかなかった点など" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px; resize: vertical; box-sizing: border-box;"></textarea>
                                        </div>
                                        
                                        <div style="margin-bottom: 12px;">
                                            <label style="font-weight: bold; color: #17a2b8; display: block; margin-bottom: 4px; font-size: 12px;">
                                                💡 次回への改善点
                                            </label>
                                            <textarea id="reflection_improvements" rows="2" placeholder="今回の経験から、次回はどのように改善しますか？" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px; resize: vertical; box-sizing: border-box;"></textarea>
                                        </div>
                                        
                                        <div style="margin-bottom: 16px;">
                                            <label style="font-weight: bold; color: #6f42c1; display: block; margin-bottom: 4px; font-size: 12px;">
                                                ⭐ 目標達成度（自己評価）
                                            </label>
                                            <select id="reflection_achievement_level" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px;">
                                                <option value="">選択してください</option>
                                                <option value="excellent">優秀（予想以上の成果）</option>
                                                <option value="good">良好（期待通りの成果）</option>
                                                <option value="partial">部分的（一部達成）</option>
                                                <option value="insufficient">不十分（見直しが必要）</option>
                                                <option value="failed">失敗（根本的な変更が必要）</option>
                                            </select>
                                        </div>
                                        
                                        <div style="display: flex; justify-content: space-between; gap: 12px;">
                                            <button onclick="saveGoalReflection()" style="flex: 1; padding: 10px; background-color: #28a745; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; font-size: 13px;">
                                                💾 振り返りを保存
                                            </button>
                                            <button onclick="closeGoalReflection()" style="flex: 1; padding: 10px; background-color: #6c757d; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; font-size: 13px;">
                                                キャンセル
                                            </button>
                                        </div>
                                    </div>
                                    <!-- <div id="myProcessnetwork"></div> -->
                                </div>
                                <div id="trigger_area">
                                    <div id="trigger_area_display">
                                        <div id="conceptdisplay"></div>
                                        <div id="trigger_click"></div>
                                        <div id="trigger_area_add">
                                            <input type="button" id="inputTriggerbutton" value=" ＋ 活動を入力" onclick="inputTriggerAreaOpen()"/>
                                            <div id="trigger_add">
                                            </div>
                                        </div>
                                    </div>
                                    <div id="trigger_area_list">
                                    </div>
                                </div>
                            </div>
                            <!-- 思考過程表出化マップ　fin -->

                        </div>
                        <!--are fin-->
                    </div>
                    <!--system fin-->
                </div>
                <!--layout fin-->
            

            <!-- 　　　tab02メニュー　　　　　-->
            <!--  過去のマインドマップを表示する　-->
            <!-- <div id="tab02">
                 <div id="layout">
                 <div id="jsmind_nav2">
                 <div class ="mt_timing">
                 <select name="mttime_list" id="mttime_list"> -->
            <!-- ログイン中のユーザのMT時間を取得する -->
            <!--  -->
            <!-- </select>
                 <input type="button" class="ShowCurrentMapButton" onClick="ShowCurrentMap();" value="現在のマップを表示">
                 <input type="button" class="HideCurrentMapButton" onClick="HideCurrentMap();" value="現在のマップを隠す">
                 </div>
                 </div> -->
            <!-- 過去のマインドマップを表示する部分 -->
            <!-- <div id="jsmind_container_mrn2"> -->
            <!-- <div>過去のオントロジー</div> -->
            <!-- </div> -->
            <!-- 現在のマインドマップのコピー
                 <div id="jsmind_container_mrn3"></div>
                 </div>
                 </div> -->

                 <!--サイドメニュー　start-->
                <!-- <div id="side_menu">
                    
                    <!-- マインドマップ編集のサイドメニュー -->
                    
                    <!-- <div id="mind"> -->
                        
                        <!--チェックメニュー　Start  -->
                        

                        <!-- <div class="toi_list" style="text-align: center;"> -->
    <!-- <div id="mind_all">
        <input class="button5" type="button" onclick="showGeneration();" value="問い一覧">
         <b>マインドマップモード</b> -->
    <!-- </div> --> 
                            <!-- <div id="presen_all" hidden>
                                <input class="button5" type="button" onclick="P_showGeneration();" value="問い一覧">
                                <b>資料作成モード</b>
                            </div> -->
                        </div>

                        <div id="mind" class="side">

                        <!--ここから大槻修正-->
                        <div id = "feedback_area" style="display: none; width: 100%; overflow: auto; box-sizing: border-box;">
                            <!-- 週次目標のボタンとリストを feedback_area の直下に配置 -->
                            <div id="weekly_goal_controls" style="margin-bottom:0px; display:flex; flex-direction:column; gap:0px;">
                                <form id="weeklyGoalForm" style="display:none;"></form>
                                <div id="weeklyGoalsList" style="margin-top:0;"></div>
                            </div>

                            <!-- メモ機能エリア削除済み -->
                            <!-- <div id = "ontology_feedback"></div> -->
                            <!-- <div id = "accordion_discussion"></div>
                            <input id = "feedbackrecord" type="button" value="記録"> -->
                            <!-- 目標管理エリア（小・中・大目標） -->
    <div id="simple_goals_area" style="background: none; border: none; border-radius: 0; padding: 0; margin: 0;">
                                
                                <!-- 中・大目標（横並び・控えめ） -->
                                <!-- <div id="midlong_goal_area" style="display: flex; gap: 18px; justify-content: flex-start;">
                                    <div style="flex:1; background: #f4f4f4; border: 1.5px solid #6f42c1; border-radius: 7px; padding: 12px; min-width: 220px;">
                                        <div style="font-weight: bold; color: #6f42c1; font-size: 14px; margin-bottom: 7px;">📅 <span id="mediumGoalTitle">中目標（半年〜1年目標）</span></div>
                                        <form id="mediumGoalForm" style="display: flex; flex-direction: column; gap: 7px; margin-bottom: 7px;">
                                            <input type="text" id="mediumGoalText" placeholder="中目標を入力" style="font-size: 13px; padding: 7px; border-radius: 5px; border: 1px solid #6f42c1;">
                                            <button type="button" id="addMediumGoalBtn" style="background:#6f42c1;color:white;border:none;border-radius:5px;padding:7px 0;font-size:13px;font-weight:bold;cursor:pointer;"><span id="addMediumGoalBtnText">追加</span></button>
                                        </form>
                                        <div id="mediumGoalsList"></div>
                                    </div>
                                    <!-- <div style="flex:1; background: #f4f4f4; border: 1.5px solid #1976d2; border-radius: 7px; padding: 12px; min-width: 220px;">
                                        <div style="font-weight: bold; color: #1976d2; font-size: 14px; margin-bottom: 7px;">🎓 大目標（卒業までの目標）</div>
                                        <form id="largeGoalForm" style="display: flex; flex-direction: column; gap: 7px; margin-bottom: 7px;">
                                            <input type="text" id="largeGoalText" placeholder="大目標を入力" style="font-size: 13px; padding: 7px; border-radius: 5px; border: 1px solid #1976d2;">
                                            <button type="button" id="addLargeGoalBtn" style="background:#1976d2;color:white;border:none;border-radius:5px;padding:7px 0;font-size:13px;font-weight:bold;cursor:pointer;">追加</button>
                                        </form>
                                        <div id="largeGoalsList"></div>
                                    </div> -->
                                </div> 
                            </div>
                        </div>
                        <div id="xml_upload_area" style="display: none">
                            <!-- <form id="uploadForm" enctype="multipart/form-data"> -->
                                <!-- <div style="font-size: 15px;">XMLファイルを選んでください</div>
                                <input type="file" name="xmlFile" id="meetingUtteranceXmlFileUploader" accept=".xml"> -->
                            <!-- </form> -->
                            <!-- <button id="discussion_log_xml_file_upload_button">アップロード</button>
                            <div id="uploaded_meeting_utterance_xml_concent_display_area" style="display: none"></div> -->
                        </div>
                        <!--ここまで大槻修正-->
                        <!-- <div class="correct_reason">修正理由</div>
                            <div id="reason" align="center"></div>
                            <div class="toi_menu">問い一覧</div> -->

                        <!--  hatakeyama  -->
                        <!-- <div class="version_reason">
                            <div class="correct_reason">バージョン更新理由</div>
                            <div id="comment_balloon"class="comment balloon-under" hidden>
                                <p>バージョンを更新した理由が<br/>あれば記述しましょう！</p>
                            </div>
                            <div id="reason" style="text-align:'center'"></div>
                        </div>
                        <div class="correct_reason">ノードバージョン履歴</div>
                        <div id="node_version_log" class="node_version_log"></div> -->
                        <!--  hatakeyama  -->
                            <div id="ImageAddContent">
                                <!-- <form id="ImageForm" method="POST" enctype="multipart/form-data"> -->
                                <div class="deco-file">
                                    <label>
                                        画像追加
                                        <input id="myFile" type="file" name="ImageFile" onchange="handleFileSelect()" accept="image/*" required>
                                    </label>
                                    <p id="FilenameDisplay" class="file-names"></p>
                                </div>
                                <!-- <button id="ImageSaveButton" type="submit" class="btn btn-primary" name="myFileImage">画像保存</button> -->
                                <button id="ImageSaveButton" name="myFileImage" hidden>画像保存</button>
                                <!-- </form> -->
                            </div>
                            <div id='node_slide'>
                                <!-- <input id="finish_btn" class="presen-btn" type="button" value="資料作成終了" onclick="macrolevel_xmlLoad();"> -->
                                <input id="output_file" class="presen-btn" type="button" value="資料構成出力" onclick="OutputFile();">
                                <button id="input_btn" class="presen-btn">資料構成復元</button>
                                <input id="input_file" type="file" onclick="InputFile()" >
                            </div>
                            <div id='document_slide'>
                                <input id="finish_btn" class="presen-btn" type="button" value="資料作成終了" onclick="OutputFileS();">
                            </div>
                            <!-- <input type="file" id="myFile" style="display: none">
                                <button class="button4" onclick="selectImage()">画像追加</button> -->
                            <!-- <div>
                                <form method="post" enctype="multipart/form-data">
                                <input type="file" name="image" required>
                                <button type="submit" name="myFile">保存</button>
                                </form>
                                </div> -->
                        </div>
                        
                    </div> <!-- mind fin -->

                    
                <!-- </div>  -->
                <!--サイドメニュー　finish-->
            </div>
            <!--tab01 fin-->

            <!--  tab04メニュー　　hatakeyama　　-->
            <div id="tab04" style="display: none;">
                <div id="layout">
                    <div id="jsmind_nav2">
                        <div class ="mt_timing">
                            <!-- 時刻入力で過去のマップ表示 -->
                            <!-- ここから大槻修正 -->
                            <div id="timeselect">
                                <select id="selectiontime">
                                </select>
                                <input id="past_time_select_button" type="button" value="選択完了">
                            </div>
                            
                            <!-- <form id ="reco_peri" class="ref_peri" method="post" acion="">
                                <input id="od" name="start_date" type="datetime-local"/>
                                <span><input id="pastmap_btn" type="button" onclick="GetPastMap($('#reco_period').val());" value="過去のマップを表示" /></span>
                                <input type="button" class="ShowCurrentMapButton" onClick="ShowCurrentMap();" value="現在のマップを表示">
                                <input type="button" class="HideCurrentMapButton" onClick="HideCurrentMap();" value="現在のマップを隠す">
                            </form> -->
                            <!-- ここまで大槻修正 -->
                        </div>
                    </div>
                    <!-- ここから大槻修正 -->
                    <div id="jsmind_container_mrn4">
                        <!-- ここまで大槻修正 -->
                        <!-- 過去のマインドマップを表示する部分 -->
                        <div id="jsmind_container_mrn2"></div>
                        <!--<div>過去のオントロジー</div>-->
                        <!-- </div> -->
                        <!-- 現在のマインドマップのコピー -->
                        <div id="jsmind_container_mrn3"></div>
                        <!-- ここから大槻修正 -->
                    </div>
                    <div id="mynetwork_show"></div>
                    <!-- ここまで大槻修正 -->
                </div>
            </div>

            <!-- リフレクション　yoshioka -->
            <div id="tab03" style="display: none;">
                <div id="layout">
                    <div id="reflection_container">
                        <form id ="ref_peri" class="ref_peri" method = "post" acion="">
                            <p>リフクション期間を設定してください</p>
                            <label><input id="ref_c2" type="radio" name="ref_per" value="today" onclick="riflection_period2();" checked/>本日分のリフレクション</label>
                            <br>
                            <br>
                            <label><input id="ref_c" type="radio" name="ref_per" value="select" onclick="riflection_period();"/>リフレクション期間を指定する</label>
                            <br>
                            <input id="reflection_period" name="start_date" type="date" disabled="disabled"/>から<input id="reflection_period2" name="finish_date" type="date" disabled="disabled"/>
                            <br>
                            <br>
                            <span><input id="reflection_btn" type="button" onclick="activity_reflection();" value="リフレクション開始" /></span>
                        </form>
                        <form id ="reflection_form" class="ref_form" method = "post" action = "php/record_reflection.php" ></form>
                    </div>
                </div>
            </div>
            <!--リフレクション終了 yoshioka -->

            <!-- 履歴　yoshioka -->
            <div id="record_tab" style="display: none;">
                <div id="layout">
                    <div id="record_container">
                        <form id ="reco_peri" class="ref_peri" method = "post" acion="">
                            <p>確認したいリフレクション履歴期間を設定してください</p>
                            <label><input id="reco_c2" type="radio" name="reco_per" value="today" onclick="record_period2();" checked/>本日分のリフレクション</label>
                            <br>
                            <br>
                            <label><input id="reco_c" type="radio" name="reco_per" value="select" onclick="record_period();"/>リフレクション期間を指定する</label>
                            <br>
                            <input id="reco_period" name="start_date" type="date" disabled="disabled"/>から<input id="reco_period2" name="finish_date" type="date" disabled="disabled"/>
                            <br>
                            <br>
                            <!-- ↓idがバッティングしていたため，とりあえずコメントアウトしている． -->
                            <!-- <span><input id="reflection_btn" type="button" onclick="get_recordAAAA();" value="リフレクション履歴表示" /></span> -->
                        </form>
                        <div id ="record_table"></div>
                    </div>
                </div>
            </div>
            <!--履歴 yoshioka -->

        </div>    


        <!-- メインメニュー　Finish -->

        <div id="macro_feedback_area" style="display: none;">
            <!-- <h3>【聴衆モデルによる助言】</h3>
                 <p>「学術的な意義が述べられているか」を主題の一つとして選択していますが，「どのような新規性がありますか？」の問いには，答える必要はありませんか？</p>
                 <textarea placeholder='回答' style='width:300px; height:100px;'></textarea>
                 </br></br></br>
                 <p>今回の発表では分野外の聴衆から理解を得る必要があります．「学術的な意義が述べられているか」を主題に設定する必要はありませんか？</p>
                 <input type="button" value="必要ある"><input type="button" value="必要ない">
                 <br>
                 <p>「どのような新規性がありますか？」の問いには，答える必要はありませんか？</p>
                 <textarea placeholder='回答' style='width:300px; height:100px;'></textarea>
                 <br><br></br>
                 <button>終了</button>
                 <p>　</p> -->

        </div>


        <dialog id="meetingAiLogDialog" class="meeting-ai-log-dialog" aria-labelledby="meetingAiLogTitle">
            <div class="meeting-ai-log-dialog-header">
                <div>
            <h2 id="meetingAiLogTitle">研究ミーティング資料</h2>
                    <p>ログは現在の研究マップに保存され、アップロードした本人だけが閲覧できます。</p>
                </div>
                <button type="button" class="meeting-ai-log-close" id="meetingAiLogClose" aria-label="閉じる">×</button>
            </div>
            <form id="meetingAiLogUploadForm" enctype="multipart/form-data">
                <label for="meetingAiLogFile">研究ミーティング資料（XML・PDF・Word .docx、20 MB以下）</label>
                <input id="meetingAiLogFile" name="meeting_file" type="file" accept=".xml,.pdf,.docx,application/xml,text/xml,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required>
                <button type="submit" id="meetingAiLogUploadButton">資料を保存</button>
            </form>
            <p class="meeting-ai-privacy-note">PDFはテキストを抽出できる先頭100ページまで対応します。スキャン画像のみのPDF、暗号化PDF、旧式Word（.doc）は対象外です。ファイルは20 MB以下、抽出本文は合計10万文字以下です。</p>
            <p class="meeting-ai-log-status" id="meetingAiLogStatus" role="status" aria-live="polite"></p>
            <section aria-labelledby="meetingAiLogListTitle">
                <h3 id="meetingAiLogListTitle">保存済み資料</h3>
                <p>AIに提案を求める資料にチェックを入れてください（最大5件）。資料の確認だけでは解析対象に選ばれません。</p>
                <div id="meetingAiLogList"></div>
            </section>
            <section id="meetingAiLogPreviewSection" hidden aria-labelledby="meetingAiLogPreviewTitle">
                <h3 id="meetingAiLogPreviewTitle">本文プレビュー</h3>
                <p id="meetingAiLogPreviewSummary"></p>
                <ol id="meetingAiLogPreview"></ol>
            </section>
            <section id="meetingAiSuggestionControls" hidden aria-labelledby="meetingAiSuggestionTitle">
                <h3 id="meetingAiSuggestionTitle">AIに候補を提案してもらう</h3>
                <label for="meetingAiTargetMode">候補を作るマップ</label>
                <select id="meetingAiTargetMode">
                    <option value="questions">思考整理マップの問い</option>
                    <option value="methods">問い手段導出マップの研究手段</option>
                </select>
                <p id="meetingAiTargetContext" class="meeting-ai-target-context"></p>
                <button type="button" id="meetingAiSelectTargetButton">マップ上で追加先を選び直す</button>
                <label class="meeting-ai-consent">
                    <input id="meetingAiConsent" type="checkbox">
                    <span>選択した資料すべての抽出本文と、選択中ノードおよびそのマップ文脈をOpenAIへ送信することに同意します。</span>
                </label>
                <p class="meeting-ai-privacy-note">話者名とユーザーIDは送信しません。AIは候補作成時だけ利用し、回答はアプリ内に保存しません。提案の根拠には資料名と発話番号・ページ・段落などの位置を表示します。研究情報の外部送信に問題がないことを確認してください。</p>
                <button type="button" id="meetingAiAnalyzeButton" disabled>OpenAIに送信して候補を作成</button>
            </section>
            <section id="meetingAiSuggestionsSection" hidden aria-labelledby="meetingAiSuggestionsTitle">
                <h3 id="meetingAiSuggestionsTitle">提案候補</h3>
                <p id="meetingAiSuggestionsSummary"></p>
                <div id="meetingAiSuggestions"></div>
                <div id="meetingAiFollowupQuestions"></div>
            </section>
        </dialog>
        <script>window.meetingAiLogCsrfToken = <?=json_encode($_SESSION['MEETING_AI_LOG_CSRF'])?>;</script>
        <script type="text/javascript" src="js/meeting-ai-logs.js?v=11"></script>
        <script type="text/javascript" src="js/second_advice.js"></script>
        <script type="text/javascript" src="js/mindmap.js?v=20261204-ai-adoption"></script>
        <script type="text/javascript" src="js/add_node.js"></script>
        <!-- <script type="text/javascript" src="js/smart-goals.js"></script> -->
        <script type="text/javascript" src="../js/node_tag.js"></script>
        <script type="text/javascript" src="../js/ont_choose_thinking.js"></script>
        <!-- <script type="text/javascript" src="../js/thinking-process-network.js"></script> -->
        <script type="text/javascript" src="js/past_sheet.js"></script>
        <script type="text/javascript" src="js/record_presentation.js"></script>
        <script type="text/javascript" src="js/presentation.js"></script>
        <script type="text/javascript" src="js/micro.js"></script>
        <script type="text/javascript" src="js/macro.js"></script>
        <script type="text/javascript" src="js/lesson-learned-list.js"></script>
        <script type="text/javascript" src="js/research-overview.js?v=<?=time()?>"></script>
        <script type="text/javascript" src="js/srl_sidebar.js"></script>
        <script type="text/javascript" src="js/inquiry_sidebar.js"></script>
        <script type="text/javascript" src="js/macrolevel_advice.js"></script>
        <script type="text/javascript" src="js/rationality.js"></script>
        <script type="text/javascript" src="plugins/Sortable-master/Sortable.js"></script>
        <script type="text/javascript" src="plugins/Sortable-master/Sortable.min.js"></script>
        <script type="text/javascript" src="plugins/Modaal-master/dist/js/modaal.js"></script>
        <script type="text/javascript" src="plugins/Modaal-master/dist/js/modaal.min.js"></script>
        <!-- <script src="plugins/Modaal-master/dist/css/modaal.css"></script> -->
        <script type="text/javascript" src="js/ont_inquiry.js"></script>
        <script type="text/javascript" src="js/ont_inquiry_verp.js"></script>
        <script type="text/javascript" src="js/ont_choose_inquiry.js"></script>
        <script type="text/javascript" src="js/ont_choose_input_output.js"></script>
        <script type="text/javascript" src="js/ont_rationality.js"></script>
        <script type="text/javascript" src="js/ont_scenario_inquiry.js"></script>
        <script type="text/javascript" src="js/ont_audience_model.js"></script>
        <script type="text/javascript" src="js/upload.js"></script>     
        <!-- 2022.shimizu -->
        <script type="text/javascript" src="js/html2canvas.min.js"></script>
        <script type="text/javascript" src="js/add_OntologyArea.js"></script>
        <!--  ここから大槻修正　--> 
        <!-- <link href="https://cdnjs.cloudflare.com/ajax/libs/vis/4.21.0/vis-network.min.css" rel="stylesheet" type="text/css" /> -->
        <script type="text/javascript" src="./js/network.js"></script>  
        <script type="text/javascript" src="./js/readxmldata.js"></script>  
        
        <!--  ここまで大槻修正　-->
        
        <!-- メモ機能のJavaScript -->
        <script type="text/javascript">
        // メモモーダル用のロジック
        function openMemoModal() {
            document.getElementById('memo_modal').style.display = 'block';
            document.getElementById('memo_textarea').value = localStorage.getItem('user_memo') || '';
        }
        function closeMemoModal() {
            document.getElementById('memo_modal').style.display = 'none';
        }
        function saveMemo() {
            var memo = document.getElementById('memo_textarea').value;
            localStorage.setItem('user_memo', memo);
            closeMemoModal();
        }
        </script>
        <script type="text/javascript">

</script>
        <script type="text/javascript">
        // ハンバーガーメニューの開閉ロジック
        document.addEventListener('DOMContentLoaded', function() {
            var settingsBtn = document.querySelector('.settings-button');
            var hamburgerMenu = document.querySelector('.hamburger-menu');
            
            if (settingsBtn && hamburgerMenu) {
                settingsBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    hamburgerMenu.classList.toggle('active');
                });
                
                document.addEventListener('click', function(e) {
                    if (!hamburgerMenu.contains(e.target)) {
                        hamburgerMenu.classList.remove('active');
                    }
                });
            }
        });
        </script>
        
        <!-- グローバルツールチップハンドラー -->
        <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', function() {
            var tooltipEl = document.createElement('div');
            tooltipEl.id = 'global-custom-tooltip';
            document.body.appendChild(tooltipEl);

            document.body.addEventListener('mouseover', function(e) {
                var target = e.target.closest('.custom-tooltip');
                if (target) {
                    var text = target.getAttribute('data-tooltip');
                    if (text) {
                        tooltipEl.textContent = text;
                        tooltipEl.classList.add('visible');
                        
                        var rect = target.getBoundingClientRect();
                        var tooltipRect = tooltipEl.getBoundingClientRect();
                        
                        // 基本は上端の右揃え
                        var topPos = rect.top - tooltipRect.height - 8;
                        var leftPos = rect.right - tooltipRect.width;
                        
                        // IDによる特殊配置（左揃えなど）
                        if (target.id === 'srlSidebarToggle') {
                            leftPos = rect.left;
                            topPos = rect.bottom + 8; // ヘッダーにあるため下に出す
                        }
                        
                        // 画面バウンダリチェック
                        if (leftPos < 0) leftPos = 4;
                        if (leftPos + tooltipRect.width > window.innerWidth) leftPos = window.innerWidth - tooltipRect.width - 4;
                        if (topPos < 0) topPos = rect.bottom + 8; // 上にはみ出る場合は下へ
                        if (topPos + tooltipRect.height > window.innerHeight) topPos = rect.top - tooltipRect.height - 8;
                        
                        tooltipEl.style.top = topPos + 'px';
                        tooltipEl.style.left = leftPos + 'px';
                    }
                }
            });

            document.body.addEventListener('mouseout', function(e) {
                var target = e.target.closest('.custom-tooltip');
                if (target) {
                    tooltipEl.classList.remove('visible');
                }
            });
            
            // スクロール時にツールチップを非表示にする
            window.addEventListener('scroll', function() {
                tooltipEl.classList.remove('visible');
            }, true);
        });
        </script>
    </body>
</html>
