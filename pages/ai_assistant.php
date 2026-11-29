<?php
require_once '../config/session_guard.php';
require_once '../config/db.php';
require_once '../config/groq.php';

function formatAiResponse(string $content): string
{
    $content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
    $lines = preg_split('/\R/', $content);
    $html = '';
    $listType = null;

    $closeList = static function () use (&$html, &$listType): void {
        if ($listType !== null) {
            $html .= '</' . $listType . '>';
            $listType = null;
        }
    };

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            $closeList();
            continue;
        }

        $formatInline = static function (string $text): string {
            $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text);
            $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text);
            $text = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $text);
            return $text;
        };

        if (preg_match('/^#{1,3}\s+(.+)$/', $line, $matches)) {
            $closeList();
            $html .= '<h6 class="ai-response-heading">' . $formatInline($matches[1]) . '</h6>';
        } elseif (preg_match('/^[-*]\s+(.+)$/', $line, $matches)) {
            if ($listType !== 'ul') {
                $closeList();
                $html .= '<ul class="ai-response-list">';
                $listType = 'ul';
            }
            $html .= '<li>' . $formatInline($matches[1]) . '</li>';
        } elseif (preg_match('/^\d+[.)]\s+(.+)$/', $line, $matches)) {
            if ($listType !== 'ol') {
                $closeList();
                $html .= '<ol class="ai-response-list">';
                $listType = 'ol';
            }
            $html .= '<li>' . $formatInline($matches[1]) . '</li>';
        } else {
            $closeList();
            $html .= '<p class="ai-response-paragraph">' . $formatInline($line) . '</p>';
        }
    }

    $closeList();
    return $html;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$chatHistory = $_SESSION['groq_chat_history'] ?? [];
$errorMessage = '';
$assistantReply = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['clear_chat'])) {
        unset($_SESSION['groq_chat_history']);
        $chatHistory = [];
    } elseif (!empty(trim($_POST['message']))) {
        $userMessage = trim($_POST['message']);
        $chatHistory[] = ['role' => 'user', 'content' => $userMessage];

        try {
            $messages = [
                [
                    'role' => 'system',
                    'content' => 'You are the assistant inside this IT Helpdesk application. Give concise, practical answers (normally 3 to 6 short lines). Use plain language and only short headings or bullet lists; never use Markdown tables. Do not invent company names, URLs, ticket IDs, email confirmations, departments, buttons, or features. For this application: users create tickets from the Tickets page using New Ticket; ticket categories are Hardware, Software, Network, Access Request, Data Correction, and Other; priorities are Low, Medium, High, and Urgent; the lifecycle is Open, Pending (assigned to a technician), Awaiting Feedback (after a technician adds resolution notes), then Closed (after the requester reviews it). Ask one short follow-up question if needed. Help with IT support, assets, tickets, access, and troubleshooting.'
                ],
            ];

            foreach ($chatHistory as $entry) {
                $messages[] = [
                    'role' => $entry['role'],
                    'content' => $entry['content'],
                ];
            }

            $assistantReply = askGroq($messages);
            $chatHistory[] = ['role' => 'assistant', 'content' => $assistantReply];
            $_SESSION['groq_chat_history'] = $chatHistory;
        } catch (Throwable $e) {
            $errorMessage = $e->getMessage();
            array_pop($chatHistory);
        }
    }
}

$page_title = 'AI Assistant - IT Helpdesk';
$extra_css = '<style>
    .chat-box { max-height: 520px; overflow-y: auto; padding-right: .25rem; }
    .chat-message { line-height: 1.55; overflow-wrap: anywhere; }
    .ai-response-heading { font-size: .98rem; font-weight: 700; margin: .15rem 0 .5rem; color: #1e293b; }
    .ai-response-paragraph { margin: 0 0 .55rem; }
    .ai-response-paragraph:last-child { margin-bottom: 0; }
    .ai-response-list { margin: 0 0 .55rem; padding-left: 1.25rem; }
    .ai-response-list li { margin-bottom: .25rem; }
    .chat-message code { color: #334155; background: #e2e8f0; border-radius: .25rem; padding: .1rem .3rem; }
</style>';
include '../includes/header.php';
?>

<div class="page-body">
    <div class="page-header">
        <div>
            <h1 class="page-greeting fw-bold">AI Assistant</h1>
            <p class="text-muted mb-0">Get quick IT support guidance using Groq-powered AI.</p>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-xl-9 col-lg-10">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-primary text-white border-0 px-4 py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fas fa-robot me-2"></i>
                        <strong>IT Support Assistant</strong>
                    </div>
                    <form method="POST" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <button type="submit" name="clear_chat" class="btn btn-light btn-sm rounded-pill" onclick="return confirm('Clear the conversation?');">
                            <i class="fas fa-trash-alt me-1"></i> Clear
                        </button>
                    </form>
                </div>

                <div class="card-body p-4" style="min-height: 500px; background: #f8fafc;">
                    <?php if (!empty($errorMessage)): ?>
                        <div class="alert alert-warning border-0 rounded-3">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($errorMessage); ?>
                        </div>
                    <?php endif; ?>

                    <div class="chat-box d-flex flex-column gap-3">
                        <?php if (empty($chatHistory)): ?>
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-comments fa-2x mb-3 d-block"></i>
                                <div>Ask anything about IT support, assets, tickets, or access.</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($chatHistory as $entry): ?>
                                <?php if ($entry['role'] === 'user'): ?>
                                    <div class="chat-message ms-auto bg-primary text-white rounded-4 px-3 py-2 shadow-sm" style="max-width: 75%;">
                                        <?php echo nl2br(htmlspecialchars($entry['content'])); ?>
                                    </div>
                                <?php else: ?>
                                    <div class="chat-message me-auto bg-white border rounded-4 px-3 py-2 shadow-sm" style="max-width: 80%;">
                                        <?php echo formatAiResponse($entry['content']); ?>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-footer bg-white border-0 p-3">
                    <form method="POST" class="d-flex gap-2 align-items-end">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <textarea name="message" class="form-control" rows="2" placeholder="Type your IT question here..." required></textarea>
                        <button type="submit" class="btn btn-primary px-4 py-2 rounded-3">
                            <i class="fas fa-paper-plane me-2"></i> Send
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
