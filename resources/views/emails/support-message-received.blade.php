<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>New Support Message</title>
    <style>
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6; 
            color: #333; 
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        .container { 
            max-width: 600px; 
            margin: 20px auto; 
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header { 
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: white; 
            padding: 30px 20px; 
            text-align: center; 
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        .content { 
            padding: 30px 20px; 
        }
        .info-box { 
            background: #f8fafc; 
            border-left: 4px solid #0284c7; 
            padding: 15px; 
            margin: 15px 0; 
            border-radius: 4px;
        }
        .info-box p {
            margin: 8px 0;
        }
        .label { 
            font-weight: 600; 
            color: #475569;
            display: inline-block;
            min-width: 100px;
        }
        .value {
            color: #1e293b;
        }
        .message-content {
            background: white;
            border: 1px solid #e2e8f0;
            padding: 15px;
            margin: 15px 0;
            border-radius: 4px;
            white-space: pre-line;
            line-height: 1.6;
        }
        .button { 
            display: inline-block; 
            background: #0284c7; 
            color: white !important; 
            padding: 12px 30px; 
            text-decoration: none; 
            border-radius: 6px;
            font-weight: 500;
            margin: 20px 0;
        }
        .button:hover {
            background: #0369a1;
        }
        .footer { 
            text-align: center; 
            padding: 20px; 
            color: #64748b; 
            font-size: 13px;
            background: #f8fafc;
        }
        .priority-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .priority-high {
            background: #fee2e2;
            color: #991b1b;
        }
        .priority-medium {
            background: #fef3c7;
            color: #92400e;
        }
        .priority-low {
            background: #dbeafe;
            color: #1e40af;
        }
        .priority-urgent {
            background: #fecaca;
            color: #7f1d1d;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📧 New Support Message</h1>
        </div>

        <div class="content">
            <div class="info-box">
                <p>
                    <span class="label">From:</span> 
                    <span class="value">{{ $supportMessage->user->name }}</span>
                </p>
                <p>
                    <span class="label">Email:</span> 
                    <span class="value">{{ $supportMessage->user->email }}</span>
                </p>
                <p>
                    <span class="label">User ID:</span> 
                    <span class="value">#{{ $supportMessage->user->id }}</span>
                </p>
                <p>
                    <span class="label">Subject:</span> 
                    <span class="value">{{ $supportMessage->subject }}</span>
                </p>
                <p>
                    <span class="label">Priority:</span> 
                    <span class="priority-badge priority-{{ $supportMessage->priority }}">
                        {{ ucfirst($supportMessage->priority) }}
                    </span>
                </p>
                <p>
                    <span class="label">Submitted:</span> 
                    <span class="value">{{ $supportMessage->created_at->format('M d, Y H:i') }}</span>
                </p>
            </div>

            <div class="info-box">
                <p class="label">Message:</p>
                <div class="message-content">{{ $supportMessage->message }}</div>
            </div>

            <div style="text-align: center; margin-top: 30px;">
                <a href="{{ route('admin.messages.show', $supportMessage) }}" class="button">
                    View in Admin Panel
                </a>
            </div>
        </div>

        <div class="footer">
            <p>This is an automated notification from InsureVerifyAI Support System</p>
            <p style="margin-top: 10px; font-size: 12px;">
                <a href="{{ route('admin.messages.index') }}" style="color: #0284c7; text-decoration: none;">
                    View All Messages
                </a>
            </p>
        </div>
    </div>
</body>
</html>
