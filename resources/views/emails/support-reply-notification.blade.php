<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $statusChanged ? 'Status Update' : 'New Reply' }}</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .container {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        .content {
            padding: 30px;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin: 10px 0;
        }
        .status-open { background-color: #dcfce7; color: #166534; }
        .status-in_progress { background-color: #dbeafe; color: #1e40af; }
        .status-resolved { background-color: #fef3c7; color: #92400e; }
        .status-closed { background-color: #f3f4f6; color: #374151; }
        .info-box {
            background-color: #f9fafb;
            border-left: 4px solid #667eea;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .label {
            font-weight: 600;
            color: #4b5563;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        .value {
            color: #111827;
            font-size: 14px;
        }
        .message-history {
            margin-top: 30px;
            border-top: 2px solid #e5e7eb;
            padding-top: 20px;
        }
        .message-item {
            background-color: #f9fafb;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #e5e7eb;
        }
        .message-item.admin {
            background-color: #eff6ff;
            border-left-color: #3b82f6;
        }
        .message-item.user {
            background-color: #f0fdf4;
            border-left-color: #10b981;
        }
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .message-author {
            font-weight: 600;
            color: #111827;
        }
        .message-date {
            font-size: 12px;
            color: #6b7280;
        }
        .message-body {
            color: #374151;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .button {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white !important;
            padding: 14px 28px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            margin-top: 20px;
            transition: transform 0.2s;
        }
        .button:hover {
            transform: translateY(-2px);
        }
        .footer {
            text-align: center;
            padding: 20px;
            color: #6b7280;
            font-size: 12px;
            background-color: #f9fafb;
        }
        .highlight {
            background-color: #fef3c7;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ $statusChanged ? '📋 Status Update' : '💬 New Reply' }}</h1>
        </div>

        <div class="content">
            @if($statusChanged)
                <p>Hello <strong>{{ $supportMessage->user->name }}</strong>,</p>
                <p>The status of your support message has been updated.</p>
                
                <div class="info-box">
                    <p class="label">Ticket Number</p>
                    <p class="value">{{ $supportMessage->ticket_number }}</p>
                </div>

                <div class="info-box">
                    <p class="label">Subject</p>
                    <p class="value">{{ $supportMessage->subject }}</p>
                </div>

                <div class="info-box">
                    <p class="label">Status Changed</p>
                    <p class="value">
                        <span class="status-badge status-{{ $oldStatus }}">{{ ucfirst(str_replace('_', ' ', $oldStatus)) }}</span>
                        →
                        <span class="status-badge status-{{ $newStatus }}">{{ ucfirst(str_replace('_', ' ', $newStatus)) }}</span>
                    </p>
                </div>

                @if($reply)
                    <div class="info-box">
                        <p class="label">Admin Message</p>
                        <div class="message-body">{{ $reply->message }}</div>
                    </div>
                @endif
            @else
                <p>Hello <strong>{{ $supportMessage->user->name }}</strong>,</p>
                <p>An admin has replied to your support message <span class="highlight">{{ $supportMessage->ticket_number }}</span>.</p>
                
                <div class="info-box">
                    <p class="label">Subject</p>
                    <p class="value">{{ $supportMessage->subject }}</p>
                </div>

                <div class="info-box">
                    <p class="label">Current Status</p>
                    <p class="value">
                        <span class="status-badge status-{{ $supportMessage->status }}">
                            {{ ucfirst(str_replace('_', ' ', $supportMessage->status)) }}
                        </span>
                    </p>
                </div>

                @if($reply)
                    <div class="info-box">
                        <p class="label">Admin Reply</p>
                        <div class="message-body">{{ $reply->message }}</div>
                    </div>
                @endif
            @endif

            <!-- Message History -->
            <div class="message-history">
                <h3 style="color: #111827; margin-bottom: 15px;">📝 Conversation History</h3>
                
                <!-- Original Message -->
                <div class="message-item user">
                    <div class="message-header">
                        <span class="message-author">{{ $supportMessage->user->name }} (You)</span>
                        <span class="message-date">{{ $supportMessage->created_at->format('M d, Y h:i A') }}</span>
                    </div>
                    <div class="message-body">{{ $supportMessage->message }}</div>
                </div>

                <!-- All Replies -->
                @foreach($supportMessage->replies as $historyReply)
                    <div class="message-item {{ $historyReply->is_admin ? 'admin' : 'user' }}">
                        <div class="message-header">
                            <span class="message-author">
                                {{ $historyReply->user->name }}
                                @if($historyReply->is_admin)
                                    <span style="background-color: #3b82f6; color: white; padding: 2px 6px; border-radius: 3px; font-size: 10px;">ADMIN</span>
                                @else
                                    <span style="background-color: #10b981; color: white; padding: 2px 6px; border-radius: 3px; font-size: 10px;">YOU</span>
                                @endif
                            </span>
                            <span class="message-date">{{ $historyReply->created_at->format('M d, Y h:i A') }}</span>
                        </div>
                        <div class="message-body">{{ $historyReply->message }}</div>
                    </div>
                @endforeach
            </div>

            <div style="text-align: center; margin-top: 30px;">
                <a href="{{ route('app.messages.show', $supportMessage->id) }}" class="button">
                    View Full Conversation
                </a>
            </div>
        </div>

        <div class="footer">
            <p>This is an automated notification from InsureVerifyAI Support System</p>
            <p style="margin-top: 10px; font-size: 12px;">
                <a href="{{ route('app.messages') }}" style="color: #0284c7; text-decoration: none;">
                    View All Your Messages
                </a>
            </p>
        </div>
    </div>
</body>
</html>
