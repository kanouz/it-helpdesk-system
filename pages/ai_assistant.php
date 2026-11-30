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
include '../includes/header.php';
?>

<style>
    .ai-page-header {
        background-color: #f8f9fa;
        color: #343a40;
        padding: 1rem;
        border-radius: 0.5rem 0.5rem 0 0;
        border-bottom: 1px solid #dee2e6;
    }

    .ai-page-title {
        font-size: 1.5rem;
        margin: 0;
    }

    .ai-page-subtitle {
        font-size: 0.875rem;
        margin: 0.25rem 0 0;
    }

    .ai-status-pill {
        display: inline-flex;
        align-items: center;
        background-color: rgba(0, 123, 255, 0.1);
        color: #007bff;
        padding: 0.375rem 0.75rem;
        border-radius: 1.5rem;
        font-size: 0.875rem;
    }

    .ai-status-dot {
        width: 0.5rem;
        height: 0.5rem;
        background-color: #28a745;
        border-radius: 50%;
        display: inline-block;
        margin-right: 0.5rem;
    }

    .ai-chat-card {
        border: none;
        border-radius: 0.5rem;
        overflow: hidden;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
    }

    .ai-chat-header {
        background-color: #343a40;
        color: white;
        padding: 1rem;
        border-bottom: 1px solid #495057;
    }

    .ai-chat-body {
        max-height: 60vh;
        overflow-y: auto;
        padding: 1rem;
        background-color: #f8f9fa;
    }

    .ai-composer {
        padding: 1rem;
        background-color: #fff;
        border-top: 1px solid #dee2e6;
    }

    .ai-send-button {
        background-color: #007bff;
        color: white;
        border: none;
        border-radius: 0.5rem;
        padding: 0.375rem 0.75rem;
        font-size: 1rem;
        cursor: pointer;
    }

    .ai-send-button:hover {
        background-color: #0056b3;
    }

    .chat-message {
        padding: 0.75rem;
        border-radius: 0.5rem;
        max-width: 75%;
        word-wrap: break-word;
    }

    .chat-message-user {
        background-color: #007bff;
        color: white;
        margin-left: auto;
    }

    .chat-message-assistant {
        background-color: #e9ecef;
        color: #333;
        margin-right: auto;
    }

    .ai-empty-state {
        padding: 2rem;
        border-radius: 0.5rem;
        background-color: #f1f3f5;
    }

    .ai-empty-icon {
        font-size: 3rem;
        color: #007bff;
    }

    .ai-response-heading {
        font-size: 1.25rem;
        margin: 1rem 0 0.5rem;
        color: #343a40;
    }

    .ai-response-list {
        margin: 0.5rem 0;
        padding-left: 1.5rem;
    }

    .ai-response-paragraph {
        margin: 0.5rem 0;
        color: #495057;
    }

    @media (max-width: 768px) {
        .ai-page-header {
            text-align: center;
        }

        .ai-status-pill {
            margin-top: 0.5rem;
        }
    }

    /* Compact status dot */
    .ai-status-dot {
        width: 0.375rem;
        height: 0.375rem;
    }

    /* mobile AI header */
    @media (max-width: 576px) {
        .ai-page-header {
            padding: 0.75rem;
        }

        .ai-page-title {
            font-size: 1.25rem;
        }

        .ai-page-subtitle {
            font-size: 0.75rem;
        }

        .ai-status-pill {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }

        .ai-chat-header {
            padding: 0.75rem;
        }

        .ai-chat-body {
            padding: 0.75rem;
        }

        .ai-composer {
            padding: 0.75rem;
        }

        .ai-send-button {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }

        .chat-message {
            padding: 0.5rem;
        }

        .ai-empty-state {
            padding: 1.5rem;
        }

        .ai-empty-icon {
            font-size: 2rem;
        }
    }
</style>

<div class="page-body">
    <div class="ai-page-header">
        <div>
            <h1 class="ai-page-title fw-bold">AI Assistant</h1>
            <p class="ai-page-subtitle">Get quick IT support guidance using Groq-powered AI.</p>
        </div>
        <span class="ai-status-pill"><span class="ai-status-dot"></span>AI Assistant Online</span>
    </div>

    <div class="row justify-content-center">
        <div class="col-xxl-10 col-xl-11 col-12">
            <div class="card ai-chat-card">
                <div class="card-header ai-chat-header text-white border-0 px-4 py-3 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <span class="rounded-circle bg-white bg-opacity-25 d-inline-flex align-items-center justify-content-center me-3" style="width:42px;height:42px;"><i class="fas fa-robot"></i></span>
                        <div>
                            <strong class="d-block">IT Support Assistant</strong>
                            <small class="text-white-50">Answers based on your IT Helpdesk context</small>
                        </div>
                    </div>
                    <form method="POST" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" name="clear_chat" class="btn btn-light btn-sm rounded-pill px-3" onclick="return confirm('Clear the conversation?');">
                            <i class="fas fa-trash-alt me-1"></i> Clear
                        </button>
                    </form>
                </div>

                <div class="card-body ai-chat-body p-4">
                    <?php if (!empty($errorMessage)): ?>
                        <div class="alert alert-warning border-0 rounded-3">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($errorMessage); ?>
                        </div>
                    <?php endif; ?>

                    <div class="chat-box d-flex flex-column gap-3">
                        <?php if (empty($chatHistory)): ?>
                            <div class="ai-empty-state d-flex flex-column align-items-center justify-content-center text-center text-muted py-5">
                                <span class="ai-empty-icon mb-3"><i class="fas fa-comments fa-lg"></i></span>
                                <strong class="text-dark mb-1">How can I help?</strong>
                                <span>Ask about IT support, assets, tickets, access, or troubleshooting.</span>
                            </div>
                        <?php else: ?>
                            <?php foreach ($chatHistory as $entry): ?>
                                <?php if ($entry['role'] === 'user'): ?>
                                    <div class="chat-message chat-message-user ms-auto">
                                        <?php echo nl2br(htmlspecialchars($entry['content'])); ?>
                                    </div>
                                <?php else: ?>
                                    <div class="chat-message chat-message-assistant me-auto">
                                        <?php echo formatAiResponse($entry['content']); ?>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-footer ai-composer p-3">
                    <form method="POST" class="d-flex gap-2 align-items-end">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <textarea name="message" class="form-control" rows="2" placeholder="Type your IT question here..." required></textarea>
                        <button type="submit" class="btn btn-primary ai-send-button rounded-3 px-3 py-2">
                            <i class="fas fa-paper-plane me-md-2"></i><span>Send</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
