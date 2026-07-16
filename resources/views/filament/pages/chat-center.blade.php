<x-filament-panels::page>
    <style>
        /* Layout */
        .wba-chat-layout {
            display: grid;
            gap: 1rem;
            min-height: calc(100vh - 11rem);
        }

        /* Queue worker warning banner */
        .wba-queue-warning {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            margin-bottom: 1rem;
            padding: 0.75rem 1rem;
            border-radius: 0.75rem;
            border: 1px solid rgb(253 230 138);
            background: rgb(255 251 235);
            color: rgb(146 64 14);
        }
        .dark .wba-queue-warning {
            border-color: rgb(146 64 14 / 0.5);
            background: rgb(69 39 8 / 0.4);
            color: rgb(253 230 138);
        }
        .wba-queue-warning-icon {
            width: 1.25rem;
            height: 1.25rem;
            flex-shrink: 0;
            margin-top: 0.125rem;
        }
        .wba-queue-warning-title {
            margin: 0;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .wba-queue-warning-body {
            margin: 0.125rem 0 0;
            font-size: 0.8125rem;
        }
        @media (min-width: 1024px) {
            .wba-chat-layout {
                grid-template-columns: 380px minmax(0, 1fr);
            }
        }

        /* Chat Section Card */
        .wba-chat-section {
            background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 1rem;
            border: 1px solid rgb(226 232 240);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            max-height: calc(100vh - 11rem);
            position: relative;
            box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.05), 0 1px 2px -1px rgb(0 0 0 / 0.05);
        }
        .dark .wba-chat-section {
            background: linear-gradient(145deg, rgb(30 41 59) 0%, rgb(15 23 42) 100%);
            border-color: rgb(51 65 85);
            box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.2);
        }

        /* Header */
        .wba-chat-header {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid rgb(226 232 240);
            background: rgb(248 250 252);
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .dark .wba-chat-header {
            border-bottom-color: rgb(51 65 85);
            background: rgb(30 41 59 / 0.5);
        }
        .wba-chat-header-row {
            display: flex;
            flex-direction: row !important;
            align-items: center;
            gap: 0.75rem;
            padding: 0.625rem 1rem;
        }
        .wba-chat-header-row .wba-avatar {
            width: 2.5rem;
            height: 2.5rem;
            font-size: 0.8125rem;
        }
        .wba-chat-header-row .wba-avatar-link {
            transition: opacity 0.15s ease;
        }
        .wba-chat-header-row .wba-avatar-link:hover {
            opacity: 0.8;
        }
        .wba-chat-header-row .wba-contact-info {
            flex: 1;
            min-width: 0;
        }
        .wba-chat-header-row .wba-contact-name {
            font-size: 0.9375rem;
            font-weight: 600;
            color: rgb(15 23 42);
            line-height: 1.3;
            margin: 0;
        }
        .dark .wba-chat-header-row .wba-contact-name {
            color: rgb(248 250 252);
        }
        .wba-chat-header-row .wba-contact-link {
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            transition: color 0.15s ease;
        }
        .wba-chat-header-row .wba-contact-link::after {
            content: '';
            display: inline-block;
            width: 0.875rem;
            height: 0.875rem;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke-width='2' stroke='%233b82f6'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25' /%3E%3C/svg%3E");
            background-size: contain;
            background-repeat: no-repeat;
            opacity: 0;
            transition: opacity 0.15s ease;
        }
        .wba-chat-header-row .wba-contact-link:hover::after {
            opacity: 1;
        }
        .wba-chat-header-row .wba-contact-link:hover {
            color: rgb(59 130 246);
            text-decoration: underline;
        }
        .dark .wba-chat-header-row .wba-contact-link::after {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke-width='2' stroke='%2360a5fa'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25' /%3E%3C/svg%3E");
        }
        .dark .wba-chat-header-row .wba-contact-link:hover {
            color: rgb(96 165 250);
        }
        .wba-chat-header-row .wba-contact-phone {
            font-size: 0.75rem;
            color: rgb(100 116 139);
            line-height: 1.3;
            margin: 0;
            direction: ltr;
            display: inline-block;
        }
        .dark .wba-chat-header-row .wba-contact-phone {
            color: rgb(148 163 184);
        }
        .wba-chat-header-title {
            font-size: 1.125rem;
            font-weight: 700;
            color: rgb(15 23 42);
            letter-spacing: -0.025em;
        }
        .dark .wba-chat-header-title {
            color: rgb(248 250 252);
        }
        .wba-header-actions {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            margin-inline-start: auto;
        }

        /* Service Window Indicator */
        .wba-service-window {
            display: flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.25rem 0.625rem;
            border-radius: 9999px;
            font-size: 0.6875rem;
            font-weight: 500;
            white-space: nowrap;
            cursor: help;
        }
        .wba-service-window-icon {
            width: 0.875rem;
            height: 0.875rem;
            flex-shrink: 0;
        }
        .wba-service-window-open {
            background: rgb(220 252 231);
            color: rgb(22 101 52);
        }
        .dark .wba-service-window-open {
            background: rgb(22 101 52 / 0.3);
            color: rgb(134 239 172);
        }
        .wba-service-window-closed {
            background: rgb(254 226 226);
            color: rgb(153 27 27);
        }
        .dark .wba-service-window-closed {
            background: rgb(153 27 27 / 0.3);
            color: rgb(252 165 165);
        }
        @media (max-width: 640px) {
            .wba-service-window-text {
                display: none;
            }
            .wba-service-window {
                padding: 0.375rem;
            }
        }
        .wba-service-window-warning {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: rgb(254 243 199);
            border-top: 1px solid rgb(253 224 71);
            color: rgb(146 64 14);
            font-size: 0.75rem;
        }
        .dark .wba-service-window-warning {
            background: rgb(146 64 14 / 0.2);
            border-top-color: rgb(146 64 14 / 0.3);
            color: rgb(253 224 71);
        }
        .wba-service-window-warning-icon {
            width: 1rem;
            height: 1rem;
            flex-shrink: 0;
        }

        /* Clickable Links */
        .wba-link {
            color: rgb(37 99 235);
            text-decoration: underline;
            text-underline-offset: 2px;
            word-break: break-all;
        }
        .wba-link:hover {
            color: rgb(29 78 216);
        }
        .dark .wba-link {
            color: rgb(96 165 250);
        }
        .dark .wba-link:hover {
            color: rgb(147 197 253);
        }
        /* Links in outgoing messages (on primary background) */
        .wba-message-outgoing .wba-link {
            color: rgb(254 243 199);
            text-decoration-color: rgb(254 243 199 / 0.6);
        }
        .wba-message-outgoing .wba-link:hover {
            color: white;
            text-decoration-color: white;
        }

        /* Character Counter */
        .wba-char-counter {
            font-size: 0.6875rem;
            color: rgb(100 116 139);
            text-align: end;
            padding: 0.25rem 0.5rem 0;
            direction: ltr;
        }
        .dark .wba-char-counter {
            color: rgb(148 163 184);
        }
        .wba-char-counter.wba-char-warning {
            color: rgb(245 158 11);
        }
        .wba-char-counter.wba-char-danger {
            color: rgb(239 68 68);
            font-weight: 600;
        }

        /* Toolbar Separator */
        .wba-toolbar-separator {
            width: 1px;
            height: 1rem;
            background: rgb(203 213 225);
            margin: 0 0.25rem;
        }
        .dark .wba-toolbar-separator {
            background: rgb(71 85 105);
        }

        /* CTA Button in Toolbar */
        .wba-cta-btn {
            color: rgb(37 99 235) !important;
        }
        .wba-cta-btn:hover {
            color: rgb(29 78 216) !important;
            background: rgb(219 234 254) !important;
        }
        .dark .wba-cta-btn {
            color: rgb(96 165 250) !important;
        }
        .dark .wba-cta-btn:hover {
            background: rgb(30 58 138 / 0.3) !important;
        }

        /* List Button in Toolbar */
        .wba-list-btn {
            color: rgb(22 163 74) !important;
        }
        .wba-list-btn:hover {
            color: rgb(21 128 61) !important;
            background: rgb(220 252 231) !important;
        }
        .dark .wba-list-btn {
            color: rgb(74 222 128) !important;
        }
        .dark .wba-list-btn:hover {
            background: rgb(22 101 52 / 0.3) !important;
        }

        /* Carousel Button in Toolbar */
        .wba-carousel-btn {
            color: rgb(168 85 247) !important;
        }
        .wba-carousel-btn:hover {
            color: rgb(147 51 234) !important;
            background: rgb(243 232 255) !important;
        }
        .dark .wba-carousel-btn {
            color: rgb(192 132 252) !important;
        }
        .dark .wba-carousel-btn:hover {
            background: rgb(88 28 135 / 0.3) !important;
        }

        /* Quick Replies Button in Toolbar */
        .wba-quick-replies-btn {
            color: rgb(234 179 8) !important;
        }
        .wba-quick-replies-btn:hover {
            color: rgb(202 138 4) !important;
            background: rgb(254 249 195) !important;
        }
        .dark .wba-quick-replies-btn {
            color: rgb(250 204 21) !important;
        }
        .dark .wba-quick-replies-btn:hover {
            background: rgb(113 63 18 / 0.3) !important;
        }

        /* Quick Replies Modal */
        .wba-quick-replies-modal {
            max-width: 500px;
        }
        .wba-quick-replies-list {
            max-height: 400px;
            overflow-y: auto;
        }
        .wba-quick-reply-item {
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.15s;
            border: 1px solid rgb(226 232 240);
            margin-bottom: 0.5rem;
        }
        .wba-quick-reply-item:last-child {
            margin-bottom: 0;
        }
        .wba-quick-reply-item:hover {
            background: rgb(248 250 252);
            border-color: rgb(234 179 8);
        }
        .dark .wba-quick-reply-item {
            border-color: rgb(51 65 85);
        }
        .dark .wba-quick-reply-item:hover {
            background: rgb(30 41 59);
            border-color: rgb(234 179 8);
        }
        .wba-quick-reply-title {
            font-weight: 600;
            font-size: 0.875rem;
            color: rgb(15 23 42);
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .dark .wba-quick-reply-title {
            color: rgb(248 250 252);
        }
        .wba-quick-reply-content {
            font-size: 0.8125rem;
            color: rgb(100 116 139);
            white-space: pre-wrap;
            word-break: break-word;
            line-height: 1.4;
            max-height: 60px;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .dark .wba-quick-reply-content {
            color: rgb(148 163 184);
        }
        .wba-quick-reply-badge {
            font-size: 0.625rem;
            font-weight: 600;
            padding: 0.125rem 0.375rem;
            border-radius: 9999px;
            text-transform: uppercase;
        }
        .wba-quick-reply-badge-shared {
            background: rgb(219 234 254);
            color: rgb(29 78 216);
        }
        .dark .wba-quick-reply-badge-shared {
            background: rgb(30 58 138 / 0.3);
            color: rgb(96 165 250);
        }
        .wba-quick-reply-badge-mine {
            background: rgb(220 252 231);
            color: rgb(22 101 52);
        }
        .dark .wba-quick-reply-badge-mine {
            background: rgb(22 101 52 / 0.3);
            color: rgb(134 239 172);
        }
        .wba-quick-replies-empty {
            text-align: center;
            padding: 2rem 1rem;
            color: rgb(100 116 139);
        }
        .dark .wba-quick-replies-empty {
            color: rgb(148 163 184);
        }
        .wba-quick-replies-empty-icon {
            width: 3rem;
            height: 3rem;
            margin: 0 auto 0.75rem;
            opacity: 0.5;
        }
        .wba-quick-replies-empty-text {
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }

        /* Slash Command Dropdown */
        .wba-slash-dropdown {
            position: absolute;
            bottom: 100%;
            left: 0;
            right: 0;
            margin-bottom: 0.5rem;
            background: white;
            border-radius: 0.5rem;
            box-shadow: 0 10px 25px -5px rgb(0 0 0 / 0.15), 0 8px 10px -6px rgb(0 0 0 / 0.1);
            border: 1px solid rgb(229 231 235);
            max-height: 280px;
            overflow-y: auto;
            z-index: 50;
        }
        .dark .wba-slash-dropdown {
            background: rgb(30 41 59);
            border-color: rgb(51 65 85);
        }
        .wba-slash-dropdown-header {
            padding: 0.5rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            color: rgb(100 116 139);
            border-bottom: 1px solid rgb(229 231 235);
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }
        .dark .wba-slash-dropdown-header {
            color: rgb(148 163 184);
            border-bottom-color: rgb(51 65 85);
        }
        .wba-slash-dropdown-header svg {
            width: 0.875rem;
            height: 0.875rem;
        }
        .wba-slash-dropdown-list {
            padding: 0.25rem;
        }
        .wba-slash-dropdown-item {
            padding: 0.5rem 0.75rem;
            border-radius: 0.375rem;
            cursor: pointer;
            transition: background-color 0.15s;
        }
        .wba-slash-dropdown-item:hover,
        .wba-slash-dropdown-item.wba-slash-active {
            background: rgb(243 244 246);
        }
        .dark .wba-slash-dropdown-item:hover,
        .dark .wba-slash-dropdown-item.wba-slash-active {
            background: rgb(51 65 85);
        }
        .wba-slash-dropdown-item-title {
            font-size: 0.875rem;
            font-weight: 500;
            color: rgb(17 24 39);
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }
        .dark .wba-slash-dropdown-item-title {
            color: rgb(243 244 246);
        }
        .wba-slash-dropdown-item-content {
            font-size: 0.75rem;
            color: rgb(107 114 128);
            margin-top: 0.125rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .dark .wba-slash-dropdown-item-content {
            color: rgb(156 163 175);
        }
        .wba-slash-badge {
            font-size: 0.625rem;
            padding: 0.125rem 0.375rem;
            border-radius: 9999px;
            font-weight: 500;
        }
        .wba-slash-badge-shared {
            background: rgb(219 234 254);
            color: rgb(29 78 216);
        }
        .dark .wba-slash-badge-shared {
            background: rgb(30 58 138 / 0.3);
            color: rgb(147 197 253);
        }
        .wba-slash-badge-mine {
            background: rgb(220 252 231);
            color: rgb(21 128 61);
        }
        .dark .wba-slash-badge-mine {
            background: rgb(20 83 45 / 0.3);
            color: rgb(134 239 172);
        }
        .wba-slash-empty {
            padding: 1rem;
            text-align: center;
            color: rgb(107 114 128);
            font-size: 0.875rem;
        }
        .dark .wba-slash-empty {
            color: rgb(156 163 175);
        }
        .wba-slash-hint {
            padding: 0.375rem 0.75rem;
            font-size: 0.625rem;
            color: rgb(156 163 175);
            border-top: 1px solid rgb(229 231 235);
            display: flex;
            gap: 0.75rem;
        }
        .dark .wba-slash-hint {
            border-top-color: rgb(51 65 85);
            color: rgb(107 114 128);
        }
        .wba-slash-hint kbd {
            background: rgb(243 244 246);
            padding: 0.125rem 0.25rem;
            border-radius: 0.25rem;
            font-family: inherit;
        }
        .dark .wba-slash-hint kbd {
            background: rgb(51 65 85);
        }

        /* Modal Overlay */
        .wba-modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 100;
            background: rgb(0 0 0 / 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        /* Modal Content */
        .wba-modal-content {
            background: white;
            border-radius: 0.75rem;
            box-shadow: 0 25px 50px -12px rgb(0 0 0 / 0.25);
            max-width: 480px;
            width: 100%;
            max-height: 90vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .dark .wba-modal-content {
            background: rgb(30 41 59);
        }

        /* Modal Header */
        .wba-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.25rem;
            border-bottom: 1px solid rgb(226 232 240);
        }
        .dark .wba-modal-header {
            border-bottom-color: rgb(51 65 85);
        }
        .wba-modal-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: rgb(15 23 42);
            margin: 0;
        }
        .dark .wba-modal-title {
            color: rgb(248 250 252);
        }
        .wba-modal-close {
            color: rgb(100 116 139);
            padding: 0.25rem;
            border-radius: 0.375rem;
            transition: all 0.15s;
        }
        .wba-modal-close:hover {
            color: rgb(51 65 85);
            background: rgb(241 245 249);
        }
        .dark .wba-modal-close:hover {
            color: rgb(203 213 225);
            background: rgb(51 65 85);
        }

        /* Modal Body */
        .wba-modal-body {
            padding: 1.25rem;
            overflow-y: auto;
            flex: 1;
        }

        /* Modal Footer */
        .wba-modal-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.75rem;
            padding: 1rem 1.25rem;
            border-top: 1px solid rgb(226 232 240);
        }
        .dark .wba-modal-footer {
            border-top-color: rgb(51 65 85);
        }

        /* Form Groups */
        .wba-form-group {
            margin-bottom: 1rem;
        }
        .wba-form-group:last-child {
            margin-bottom: 0;
        }
        .wba-form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: rgb(55 65 81);
            margin-bottom: 0.375rem;
        }
        .dark .wba-form-label {
            color: rgb(203 213 225);
        }
        .wba-form-label.wba-required::after {
            content: ' *';
            color: rgb(239 68 68);
        }
        .wba-form-input {
            width: 100%;
            padding: 0.5rem 0.75rem;
            border: 1px solid rgb(209 213 219);
            border-radius: 0.5rem;
            font-size: 0.875rem;
            background: white;
            color: rgb(17 24 39);
            transition: all 0.15s;
        }
        .wba-form-input:focus {
            outline: none;
            border-color: rgb(234 179 8);
            box-shadow: 0 0 0 3px rgb(234 179 8 / 0.1);
        }
        .dark .wba-form-input {
            background: rgb(51 65 85);
            border-color: rgb(71 85 105);
            color: rgb(248 250 252);
        }
        .dark .wba-form-input:focus {
            border-color: rgb(234 179 8);
        }
        .wba-form-textarea {
            resize: vertical;
            min-height: 80px;
        }
        .wba-form-hint {
            display: block;
            font-size: 0.75rem;
            color: rgb(107 114 128);
            margin-top: 0.25rem;
        }
        .dark .wba-form-hint {
            color: rgb(148 163 184);
        }

        /* List Modal Specific Styles */
        .wba-list-modal {
            max-width: 600px;
        }
        .wba-list-modal-body {
            max-height: 60vh;
            overflow-y: auto;
        }
        .wba-form-group-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.75rem;
        }
        .wba-form-group-compact {
            margin-bottom: 0.5rem !important;
        }
        .wba-form-label-sm {
            display: block;
            font-size: 0.75rem;
            font-weight: 500;
            color: rgb(51 65 85);
            margin-bottom: 0.25rem;
        }
        .dark .wba-form-label-sm {
            color: rgb(203 213 225);
        }
        .wba-form-input-sm {
            font-size: 0.875rem !important;
            padding: 0.375rem 0.625rem !important;
        }
        .wba-form-input-xs {
            font-size: 0.75rem !important;
            padding: 0.25rem 0.5rem !important;
        }
        .wba-form-hint-sm {
            display: block;
            font-size: 0.625rem;
            color: rgb(107 114 128);
            margin-top: 0.125rem;
        }
        .dark .wba-form-hint-sm {
            color: rgb(148 163 184);
        }
        .wba-form-hint-xs {
            display: block;
            font-size: 0.625rem;
            color: rgb(148 163 184);
            margin-top: 0.125rem;
        }
        .wba-btn-add-section {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.75rem;
            color: rgb(37 99 235);
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            transition: all 0.15s;
        }
        .wba-btn-add-section:hover {
            background: rgb(219 234 254);
        }
        .wba-btn-add-section:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .dark .wba-btn-add-section {
            color: rgb(96 165 250);
        }
        .dark .wba-btn-add-section:hover {
            background: rgb(30 58 138 / 0.3);
        }
        .wba-btn-add-row {
            display: inline-flex;
            align-items: center;
            gap: 0.125rem;
            font-size: 0.625rem;
            color: rgb(22 163 74);
            padding: 0.125rem 0.375rem;
            border-radius: 0.25rem;
            transition: all 0.15s;
        }
        .wba-btn-add-row:hover {
            background: rgb(220 252 231);
        }
        .dark .wba-btn-add-row {
            color: rgb(74 222 128);
        }
        .dark .wba-btn-add-row:hover {
            background: rgb(22 101 52 / 0.3);
        }
        .wba-btn-remove {
            color: rgb(239 68 68);
            padding: 0.25rem;
            border-radius: 0.25rem;
            transition: all 0.15s;
        }
        .wba-btn-remove:hover {
            background: rgb(254 226 226);
        }
        .dark .wba-btn-remove:hover {
            background: rgb(127 29 29 / 0.3);
        }
        .wba-btn-remove-sm {
            color: rgb(239 68 68);
            padding: 0.125rem;
            border-radius: 0.125rem;
            transition: all 0.15s;
        }
        .wba-btn-remove-sm:hover {
            background: rgb(254 226 226);
        }
        .dark .wba-btn-remove-sm:hover {
            background: rgb(127 29 29 / 0.3);
        }
        .wba-list-sections {
            margin-top: 0.5rem;
        }
        .wba-list-section {
            background: rgb(248 250 252);
            border: 1px solid rgb(226 232 240);
            border-radius: 0.5rem;
            padding: 0.75rem;
            margin-bottom: 0.75rem;
        }
        .dark .wba-list-section {
            background: rgb(15 23 42);
            border-color: rgb(51 65 85);
        }
        .wba-list-section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        .wba-list-section-number {
            font-size: 0.75rem;
            font-weight: 600;
            color: rgb(71 85 105);
        }
        .dark .wba-list-section-number {
            color: rgb(148 163 184);
        }
        .wba-list-rows {
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px solid rgb(226 232 240);
        }
        .dark .wba-list-rows {
            border-top-color: rgb(51 65 85);
        }
        .wba-list-rows-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.375rem;
        }
        .wba-list-row {
            background: white;
            border: 1px solid rgb(226 232 240);
            border-radius: 0.375rem;
            padding: 0.5rem;
            margin-bottom: 0.375rem;
        }
        .dark .wba-list-row {
            background: rgb(30 41 59);
            border-color: rgb(51 65 85);
        }
        .wba-list-row-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.25rem;
        }
        .wba-list-row-number {
            font-size: 0.625rem;
            font-weight: 500;
            color: rgb(100 116 139);
        }
        .dark .wba-list-row-number {
            color: rgb(148 163 184);
        }
        .wba-list-row-fields {
            display: flex;
            flex-wrap: wrap;
            gap: 0.375rem;
        }
        .wba-list-row-field {
            flex: 1;
            min-width: 100px;
        }
        .wba-list-row-field-wide {
            flex: 2;
            min-width: 150px;
        }

        /* Carousel Modal Specific Styles */
        .wba-carousel-modal {
            max-width: 650px;
        }
        .wba-carousel-modal-body {
            max-height: 65vh;
            overflow-y: auto;
        }
        .wba-media-type-toggle {
            display: flex;
            gap: 0.5rem;
        }
        .wba-media-type-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            border: 1px solid rgb(226 232 240);
            border-radius: 0.5rem;
            color: rgb(71 85 105);
            background: white;
            transition: all 0.15s;
        }
        .wba-media-type-btn:hover {
            border-color: rgb(168 85 247);
            color: rgb(168 85 247);
        }
        .wba-media-type-btn.active {
            border-color: rgb(168 85 247);
            background: rgb(243 232 255);
            color: rgb(147 51 234);
        }
        .dark .wba-media-type-btn {
            background: rgb(30 41 59);
            border-color: rgb(51 65 85);
            color: rgb(148 163 184);
        }
        .dark .wba-media-type-btn:hover {
            border-color: rgb(192 132 252);
            color: rgb(192 132 252);
        }
        .dark .wba-media-type-btn.active {
            border-color: rgb(192 132 252);
            background: rgb(88 28 135 / 0.3);
            color: rgb(192 132 252);
        }
        .wba-carousel-cards {
            margin-top: 0.5rem;
        }
        .wba-carousel-card {
            background: rgb(248 250 252);
            border: 1px solid rgb(226 232 240);
            border-radius: 0.5rem;
            padding: 0.75rem;
            margin-bottom: 0.75rem;
        }
        .dark .wba-carousel-card {
            background: rgb(15 23 42);
            border-color: rgb(51 65 85);
        }
        .wba-carousel-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        .wba-carousel-card-number {
            font-size: 0.75rem;
            font-weight: 600;
            color: rgb(168 85 247);
        }
        .dark .wba-carousel-card-number {
            color: rgb(192 132 252);
        }
        .wba-carousel-card-fields {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .wba-carousel-card-button-fields {
            display: flex;
            gap: 0.5rem;
        }
        .wba-carousel-card-button-fields > div {
            flex: 1;
        }

        .wba-search-active {
            background: rgb(99 102 241 / 0.1) !important;
            color: rgb(99 102 241) !important;
        }

        /* Message Search */
        .wba-message-search {
            padding: 0.5rem 1rem 0.75rem;
            border-top: 1px solid rgb(226 232 240);
        }
        .dark .wba-message-search {
            border-top-color: rgb(51 65 85);
        }
        .wba-message-search-input-wrapper {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: white;
            border: 1px solid rgb(226 232 240);
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
        }
        .dark .wba-message-search-input-wrapper {
            background: rgb(30 41 59);
            border-color: rgb(51 65 85);
        }
        .wba-message-search-icon {
            width: 1rem;
            height: 1rem;
            color: rgb(148 163 184);
            flex-shrink: 0;
        }
        .wba-message-search-input {
            flex: 1;
            border: none;
            background: transparent;
            font-size: 0.875rem;
            color: rgb(15 23 42);
            outline: none;
        }
        .wba-message-search-input::placeholder {
            color: rgb(148 163 184);
        }
        .dark .wba-message-search-input {
            color: rgb(248 250 252);
        }
        .wba-message-search-clear {
            padding: 0.25rem;
            border-radius: 0.25rem;
            color: rgb(148 163 184);
            cursor: pointer;
            transition: all 0.15s;
        }
        .wba-message-search-clear:hover {
            background: rgb(241 245 249);
            color: rgb(100 116 139);
        }
        .dark .wba-message-search-clear:hover {
            background: rgb(51 65 85);
            color: rgb(203 213 225);
        }
        .wba-message-search-count {
            font-size: 0.75rem;
            color: rgb(100 116 139);
            margin-top: 0.375rem;
            padding-inline-start: 0.25rem;
        }
        .dark .wba-message-search-count {
            color: rgb(148 163 184);
        }

        /* Load More Button */
        .wba-load-more-container {
            display: flex;
            justify-content: center;
            padding-block-end: 0.5rem;
        }
        .wba-load-more-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            font-size: 0.8125rem;
            font-weight: 500;
            color: rgb(71 85 105);
            background: rgb(241 245 249);
            border: 1px solid rgb(226 232 240);
            border-radius: 9999px;
            cursor: pointer;
            transition: all 0.15s;
        }
        .wba-load-more-btn:hover {
            background: rgb(226 232 240);
            color: rgb(51 65 85);
        }
        .wba-load-more-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .dark .wba-load-more-btn {
            color: rgb(148 163 184);
            background: rgb(51 65 85);
            border-color: rgb(71 85 105);
        }
        .dark .wba-load-more-btn:hover {
            background: rgb(71 85 105);
            color: rgb(203 213 225);
        }

        /* Chat List */
        .wba-chat-list {
            flex: 1;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: rgb(203 213 225) transparent;
        }
        .wba-chat-list::-webkit-scrollbar { width: 6px; }
        .wba-chat-list::-webkit-scrollbar-track { background: transparent; }
        .wba-chat-list::-webkit-scrollbar-thumb { background: rgb(203 213 225); border-radius: 3px; }
        .dark .wba-chat-list::-webkit-scrollbar-thumb { background: rgb(71 85 105); }

        /* Chat Item */
        .wba-chat-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.25rem;
            width: 100%;
            text-align: start;
            transition: all 0.2s ease;
            border-bottom: 1px solid rgb(241 245 249);
            background: transparent;
            cursor: pointer;
            border-inline-start: 3px solid transparent;
        }
        .dark .wba-chat-item {
            border-bottom-color: rgb(51 65 85 / 0.5);
        }
        .wba-chat-item:hover {
            background: rgb(241 245 249);
        }
        .dark .wba-chat-item:hover {
            background: rgb(51 65 85 / 0.3);
        }
        .wba-chat-item.selected {
            background: linear-gradient(90deg, rgb(254 243 199 / 0.5) 0%, rgb(254 249 195 / 0.3) 100%);
            border-inline-start-color: rgb(245 158 11);
        }
        .dark .wba-chat-item.selected {
            background: linear-gradient(90deg, rgb(120 90 40 / 0.2) 0%, rgb(100 80 30 / 0.1) 100%);
            border-inline-start-color: rgb(180 140 60);
        }

        /* Avatar */
        .wba-avatar {
            width: 3.25rem;
            height: 3.25rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.875rem;
            font-weight: 700;
            flex-shrink: 0;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            overflow: hidden;
        }
        .wba-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        /* Avatar color variants - picked based on phone hash */
        .wba-avatar-0 { background: linear-gradient(135deg, rgb(239 68 68) 0%, rgb(220 38 38) 100%); color: #fff; }
        .wba-avatar-1 { background: linear-gradient(135deg, rgb(249 115 22) 0%, rgb(234 88 12) 100%); color: #fff; }
        .wba-avatar-2 { background: linear-gradient(135deg, rgb(34 197 94) 0%, rgb(22 163 74) 100%); color: #fff; }
        .wba-avatar-3 { background: linear-gradient(135deg, rgb(59 130 246) 0%, rgb(37 99 235) 100%); color: #fff; }
        .wba-avatar-4 { background: linear-gradient(135deg, rgb(168 85 247) 0%, rgb(147 51 234) 100%); color: #fff; }
        .wba-avatar-5 { background: linear-gradient(135deg, rgb(236 72 153) 0%, rgb(219 39 119) 100%); color: #fff; }
        .wba-avatar-6 { background: linear-gradient(135deg, rgb(20 184 166) 0%, rgb(13 148 136) 100%); color: #fff; }
        .wba-avatar-7 { background: linear-gradient(135deg, rgb(99 102 241) 0%, rgb(79 70 229) 100%); color: #fff; }
        /* Dark mode - slightly muted versions */
        .dark .wba-avatar-0 { background: linear-gradient(135deg, rgb(185 28 28) 0%, rgb(153 27 27) 100%); }
        .dark .wba-avatar-1 { background: linear-gradient(135deg, rgb(180 83 9) 0%, rgb(154 52 18) 100%); }
        .dark .wba-avatar-2 { background: linear-gradient(135deg, rgb(21 128 61) 0%, rgb(22 101 52) 100%); }
        .dark .wba-avatar-3 { background: linear-gradient(135deg, rgb(29 78 216) 0%, rgb(30 64 175) 100%); }
        .dark .wba-avatar-4 { background: linear-gradient(135deg, rgb(126 34 206) 0%, rgb(107 33 168) 100%); }
        .dark .wba-avatar-5 { background: linear-gradient(135deg, rgb(190 24 93) 0%, rgb(157 23 77) 100%); }
        .dark .wba-avatar-6 { background: linear-gradient(135deg, rgb(15 118 110) 0%, rgb(17 94 89) 100%); }
        .dark .wba-avatar-7 { background: linear-gradient(135deg, rgb(67 56 202) 0%, rgb(55 48 163) 100%); }

        /* Chat Info */
        .wba-chat-name {
            font-weight: 600;
            font-size: 0.9375rem;
            color: rgb(15 23 42);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .dark .wba-chat-name {
            color: rgb(241 245 249);
        }
        .wba-chat-preview {
            font-size: 0.8125rem;
            color: rgb(100 116 139);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .dark .wba-chat-preview {
            color: rgb(148 163 184);
        }
        .wba-chat-time {
            font-size: 0.6875rem;
            color: rgb(148 163 184);
            flex-shrink: 0;
            font-weight: 500;
        }
        .dark .wba-chat-time {
            color: rgb(100 116 139);
        }

        /* Messages Area */
        .wba-messages-area {
            flex: 1;
            overflow-y: auto;
            padding: 1.5rem;
            background: rgb(241 245 249);
            scrollbar-width: thin;
        }
        .dark .wba-messages-area {
            background: rgb(15 23 42);
        }

        /* Message Bubbles */
        .wba-message {
            max-width: 70%;
            border-radius: 1.25rem;
            padding: 0.75rem 1rem;
            font-size: 0.9375rem;
            line-height: 1.5;
            position: relative;
            animation: messageSlide 0.2s ease-out;
        }
        @keyframes messageSlide {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .wba-message-outgoing {
            background: linear-gradient(135deg, rgb(251 191 36) 0%, rgb(245 158 11) 100%);
            color: #ffffff;
            border-bottom-left-radius: 0.375rem;
        }
        .dark .wba-message-outgoing {
            background: linear-gradient(135deg, rgb(160 120 50) 0%, rgb(130 95 35) 100%);
            color: rgb(255 250 240);
        }
        .wba-message-incoming {
            background: #ffffff;
            color: rgb(30 41 59);
            border-bottom-right-radius: 0.375rem;
        }
        .dark .wba-message-incoming {
            background: rgb(51 65 85);
            color: rgb(241 245 249);
        }
        .wba-message-time {
            font-size: 0.625rem;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        .wba-message-outgoing .wba-message-time {
            color: rgb(255 255 255 / 0.75);
            justify-content: flex-end;
        }
        .wba-message-incoming .wba-message-time {
            color: rgb(148 163 184);
        }
        .wba-message-status {
            font-size: 0.75rem;
        }
        .wba-message-status-read { color: rgb(59 130 246); }
        .wba-message-outgoing .wba-message-status-read { color: rgb(255 255 255); }
        .wba-message-status-failed { color: rgb(252 165 165); }
        .wba-message-outgoing .wba-message-status-failed { color: rgb(254 202 202); }

        /* Message Input Area */
        .wba-message-input-area {
            padding: 0.75rem 1rem;
            border-top: 1px solid rgb(226 232 240);
            background: rgb(248 250 252);
            display: flex;
            align-items: flex-end;
            gap: 0.5rem;
        }
        .dark .wba-message-input-area {
            border-top-color: rgb(51 65 85);
            background: rgb(30 41 59 / 0.5);
        }
        .wba-message-input-area .fi-input-wrp {
            background: white;
        }
        .dark .wba-message-input-area .fi-input-wrp {
            background: rgb(30 41 59);
        }

        /* Empty State */
        .wba-chat-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex: 1;
            padding: 3rem;
            text-align: center;
        }
        .wba-chat-empty-icon {
            width: 5rem;
            height: 5rem;
            padding: 1.25rem;
            border-radius: 50%;
            background: linear-gradient(135deg, rgb(241 245 249) 0%, rgb(226 232 240) 100%);
            color: rgb(148 163 184);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .dark .wba-chat-empty-icon {
            background: linear-gradient(135deg, rgb(51 65 85) 0%, rgb(71 85 105) 100%);
            color: rgb(100 116 139);
        }
        .wba-chat-empty-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: rgb(15 23 42);
            margin-bottom: 0.5rem;
        }
        .dark .wba-chat-empty-title {
            color: rgb(241 245 249);
        }
        .wba-chat-empty-text {
            font-size: 0.875rem;
            color: rgb(100 116 139);
            max-width: 280px;
        }
        .dark .wba-chat-empty-text {
            color: rgb(148 163 184);
        }

        /* Loading Overlay */
        .wba-loading-overlay {
            position: absolute;
            inset: 0;
            z-index: 20;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgb(255 255 255 / 0.85);
            backdrop-filter: blur(8px);
        }
        .dark .wba-loading-overlay {
            background: rgb(15 23 42 / 0.85);
        }
        .wba-loading-text {
            font-size: 0.875rem;
            font-weight: 500;
            color: rgb(71 85 105);
        }
        .dark .wba-loading-text {
            color: rgb(203 213 225);
        }

        /* Unread Badge */
        .wba-unread-badge {
            min-width: 1.25rem;
            height: 1.25rem;
            padding: 0 0.375rem;
            border-radius: 9999px;
            background: rgb(34 197 94);
            color: #ffffff;
            font-size: 0.6875rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .dark .wba-unread-badge {
            background: rgb(22 163 74);
        }

        /* Load More Chats Button */
        .wba-load-more-chats {
            padding: 0.75rem 1rem;
            border-top: 1px solid #e5e7eb;
        }
        .dark .wba-load-more-chats {
            border-color: #374151;
        }
        .wba-load-more-btn {
            width: 100%;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            background: #f3f4f6;
            color: #374151;
            font-size: 0.875rem;
            font-weight: 500;
            border: none;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .wba-load-more-btn:hover {
            background: #e5e7eb;
        }
        .wba-load-more-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .dark .wba-load-more-btn {
            background: #374151;
            color: #e5e7eb;
        }
        .dark .wba-load-more-btn:hover {
            background: #4b5563;
        }

        /* Filter Tabs */
        .wba-filter-tabs {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.75rem;
        }
        .wba-filter-tab {
            flex: 1;
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            background: transparent;
            color: #6b7280;
            font-size: 0.8125rem;
            font-weight: 500;
            border: 1px solid #e5e7eb;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.375rem;
        }
        .wba-filter-tab:hover {
            background: #f3f4f6;
            color: #374151;
        }
        .wba-filter-tab.active {
            background: #f59e0b;
            color: white;
            border-color: #f59e0b;
        }
        .wba-filter-tab.active:hover {
            background: #d97706;
            border-color: #d97706;
        }
        .dark .wba-filter-tab {
            color: #9ca3af;
            border-color: #374151;
        }
        .dark .wba-filter-tab:hover {
            background: #374151;
            color: #e5e7eb;
        }
        .dark .wba-filter-tab.active {
            background: #f59e0b;
            color: white;
            border-color: #f59e0b;
        }
        .wba-filter-badge {
            min-width: 1.125rem;
            height: 1.125rem;
            padding: 0 0.25rem;
            border-radius: 9999px;
            background: #ef4444;
            color: white;
            font-size: 0.6875rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .wba-filter-tab.active .wba-filter-badge {
            background: white;
            color: #f59e0b;
        }

        /* Direction indicator */
        .wba-direction-indicator {
            opacity: 0.5;
            margin-inline-end: 0.25rem;
        }

        /* Type badge */
        .wba-type-badge {
            display: inline-block;
            font-size: 0.625rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.125rem 0.375rem;
            border-radius: 0.25rem;
            margin-bottom: 0.375rem;
            background: rgb(0 0 0 / 0.1);
        }
        .dark .wba-type-badge {
            background: rgb(255 255 255 / 0.1);
        }

        /* Media thumbnail */
        .wba-media-thumbnail {
            width: 200px;
            height: 200px;
            border-radius: 0.75rem;
            overflow: hidden;
            cursor: pointer;
            position: relative;
            background: rgb(226 232 240);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.2s ease;
        }
        .wba-media-thumbnail:hover {
            transform: scale(1.02);
        }
        .dark .wba-media-thumbnail {
            background: rgb(51 65 85);
        }
        .wba-media-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .wba-media-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            color: rgb(148 163 184);
            font-size: 0.75rem;
        }
        .dark .wba-media-placeholder {
            color: rgb(100 116 139);
        }
        .wba-media-play-icon {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgb(0 0 0 / 0.3);
        }
        .wba-media-play-icon svg {
            width: 3rem;
            height: 3rem;
            color: white;
        }

        /* Video Player */
        .wba-video-container {
            width: 250px;
            min-height: 140px;
            border-radius: 0.75rem;
            overflow: hidden;
            background: rgb(226 232 240);
            position: relative;
        }
        .dark .wba-video-container {
            background: rgb(51 65 85);
        }
        .wba-video-wrapper {
            position: relative;
            width: 100%;
        }
        .wba-video-player {
            width: 100%;
            max-height: 300px;
            border-radius: 0.75rem;
            display: block;
            background: #000;
        }
        .wba-video-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            color: rgb(148 163 184);
            font-size: 0.75rem;
            min-height: 140px;
            padding: 1rem;
        }
        .dark .wba-video-placeholder {
            color: rgb(100 116 139);
        }
        .wba-video-error {
            color: rgb(239 68 68);
        }
        .dark .wba-video-error {
            color: rgb(248 113 113);
        }
        .wba-video-play-overlay {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            background: rgb(0 0 0 / 0.2);
            transition: background 0.2s ease;
        }
        .wba-video-play-overlay:hover {
            background: rgb(0 0 0 / 0.3);
        }
        .wba-video-play-btn {
            width: 3.5rem;
            height: 3.5rem;
            border-radius: 50%;
            background: rgb(255 255 255 / 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgb(15 23 42);
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            transition: transform 0.2s ease;
        }
        .wba-video-play-overlay:hover .wba-video-play-btn {
            transform: scale(1.1);
        }
        .wba-video-fullscreen-btn {
            position: absolute;
            top: 0.5rem;
            left: 0.5rem;
            width: 2rem;
            height: 2rem;
            border-radius: 0.375rem;
            background: rgb(0 0 0 / 0.5);
            color: white;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        .wba-video-wrapper:hover .wba-video-fullscreen-btn {
            opacity: 1;
        }
        .wba-video-fullscreen-btn:hover {
            background: rgb(0 0 0 / 0.7);
        }

        /* Sticker */
        .wba-sticker {
            width: 150px;
            height: 150px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .wba-sticker-img {
            max-width: 150px;
            max-height: 150px;
            object-fit: contain;
        }
        .wba-sticker-loading,
        .wba-sticker-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            color: rgb(148 163 184);
        }
        .dark .wba-sticker-loading,
        .dark .wba-sticker-placeholder {
            color: rgb(100 116 139);
        }

        /* Album Grid */
        .wba-album-grid {
            display: grid;
            gap: 0.25rem;
            border-radius: 0.75rem;
            overflow: hidden;
            width: 250px;
        }
        .wba-album-2 {
            grid-template-columns: repeat(2, 1fr);
        }
        .wba-album-3 {
            grid-template-columns: repeat(2, 1fr);
        }
        .wba-album-3 .wba-album-item:first-child {
            grid-column: span 2;
        }
        .wba-album-4 {
            grid-template-columns: repeat(2, 1fr);
        }
        .wba-album-item {
            aspect-ratio: 1;
            background: rgb(226 232 240);
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: transform 0.2s ease;
        }
        .wba-album-item:hover {
            opacity: 0.9;
        }
        .dark .wba-album-item {
            background: rgb(51 65 85);
        }
        .wba-album-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .wba-album-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            color: rgb(148 163 184);
        }
        .dark .wba-album-placeholder {
            color: rgb(100 116 139);
        }
        .wba-album-label {
            display: flex;
            align-items: center;
            gap: 0.375rem;
            margin-top: 0.5rem;
            font-size: 0.75rem;
            color: rgb(100 116 139);
        }
        .dark .wba-album-label {
            color: rgb(148 163 184);
        }

        /* Lightbox */
        .wba-lightbox {
            position: fixed;
            inset: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgb(0 0 0 / 0.9);
            backdrop-filter: blur(8px);
            padding: 2rem;
        }
        .wba-lightbox-content {
            max-width: 90vw;
            max-height: 90vh;
            position: relative;
        }
        .wba-lightbox-content img {
            max-width: 100%;
            max-height: 85vh;
            border-radius: 0.5rem;
            object-fit: contain;
        }
        .wba-lightbox-close {
            position: absolute;
            top: -2.5rem;
            right: 0;
            background: rgb(255 255 255 / 0.1);
            border: none;
            border-radius: 50%;
            width: 2.5rem;
            height: 2.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: white;
            transition: background 0.2s ease;
        }
        .wba-lightbox-close:hover {
            background: rgb(255 255 255 / 0.2);
        }
        .wba-lightbox-loading {
            color: white;
            text-align: center;
        }

        /* Audio Player */
        .wba-audio-player {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem;
            min-width: 220px;
            max-width: 280px;
            direction: ltr; /* Force LTR for play button on left */
        }
        .wba-audio-btn {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 50%;
            border: none;
            background: rgb(255 255 255 / 0.2);
            color: inherit;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: background 0.2s ease;
        }
        .wba-audio-btn:hover {
            background: rgb(255 255 255 / 0.3);
        }
        .wba-message-incoming .wba-audio-btn {
            background: rgb(0 0 0 / 0.1);
        }
        .wba-message-incoming .wba-audio-btn:hover {
            background: rgb(0 0 0 / 0.15);
        }
        .wba-audio-content {
            flex: 1;
            min-width: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .wba-audio-bar {
            flex: 1;
            height: 4px;
            background: rgb(255 255 255 / 0.3);
            border-radius: 2px;
            position: relative;
            cursor: pointer;
        }
        .wba-message-incoming .wba-audio-bar {
            background: rgb(0 0 0 / 0.15);
        }
        .wba-audio-progress {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            background: currentColor;
            border-radius: 2px;
            transition: width 0.1s linear;
        }
        .wba-audio-time {
            font-size: 0.6875rem;
            opacity: 0.8;
            font-variant-numeric: tabular-nums;
            line-height: 1;
        }
        .wba-audio-loading {
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 220px;
            padding: 0.75rem;
            gap: 0.5rem;
            font-size: 0.8125rem;
        }

        /* Contact Card - Full WhatsApp Contact Support */
        .wba-contact-card-full {
            min-width: 220px;
            max-width: 280px;
            border-radius: 0.75rem;
            overflow: hidden;
            background: rgb(248 250 252);
            border: 1px solid rgb(226 232 240);
        }
        .dark .wba-contact-card-full {
            background: rgb(30 41 59);
            border-color: rgb(51 65 85);
        }
        .wba-contact-card-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .wba-contact-card-header:hover {
            background: rgb(241 245 249);
        }
        .dark .wba-contact-card-header:hover {
            background: rgb(51 65 85);
        }
        .wba-contact-card-avatar {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 50%;
            background: linear-gradient(135deg, rgb(99 102 241) 0%, rgb(79 70 229) 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.875rem;
            flex-shrink: 0;
        }
        .wba-contact-card-main {
            flex: 1;
            min-width: 0;
        }
        .wba-contact-card-label {
            font-size: 0.625rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            opacity: 0.6;
            margin-bottom: 0.125rem;
        }
        .wba-contact-card-name {
            font-weight: 600;
            font-size: 0.9375rem;
            line-height: 1.3;
        }
        .wba-contact-card-subtitle {
            font-size: 0.75rem;
            opacity: 0.7;
            margin-top: 0.125rem;
        }
        .wba-contact-card-expand {
            color: rgb(148 163 184);
            transition: transform 0.2s ease;
            flex-shrink: 0;
        }
        .wba-contact-card-expand.expanded {
            transform: rotate(180deg);
        }
        .wba-contact-card-details {
            border-top: 1px solid rgb(226 232 240);
            padding: 0.5rem 0;
        }
        .dark .wba-contact-card-details {
            border-top-color: rgb(51 65 85);
        }
        .wba-contact-section {
            padding: 0.25rem 0;
        }
        .wba-contact-section + .wba-contact-section {
            border-top: 1px solid rgb(241 245 249);
        }
        .dark .wba-contact-section + .wba-contact-section {
            border-top-color: rgb(51 65 85);
        }
        .wba-contact-item {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            padding: 0.375rem 0.75rem;
        }
        .wba-contact-item-icon {
            width: 1rem;
            height: 1rem;
            color: rgb(148 163 184);
            flex-shrink: 0;
            margin-top: 0.125rem;
        }
        .wba-contact-item-content {
            flex: 1;
            min-width: 0;
        }
        .wba-contact-item-value {
            display: block;
            font-size: 0.8125rem;
            word-break: break-word;
        }
        .wba-contact-item-type {
            display: inline-block;
            font-size: 0.6875rem;
            opacity: 0.6;
            margin-left: 0.25rem;
        }
        .wba-contact-item-badge {
            display: inline-block;
            font-size: 0.625rem;
            background: rgb(34 197 94);
            color: white;
            padding: 0.0625rem 0.375rem;
            border-radius: 9999px;
            margin-left: 0.25rem;
        }
        .wba-contact-item-link {
            color: rgb(59 130 246);
            text-decoration: none;
            word-break: break-all;
        }
        .wba-contact-item-link:hover {
            text-decoration: underline;
        }
        .dark .wba-contact-item-link {
            color: rgb(96 165 250);
        }

        /* Location Card */
        .wba-location-card {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.5rem;
            min-width: 200px;
        }
        .wba-location-icon {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 50%;
            background: linear-gradient(135deg, rgb(239 68 68) 0%, rgb(220 38 38) 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .wba-location-info {
            flex: 1;
            min-width: 0;
        }
        .wba-location-name {
            font-weight: 600;
            font-size: 0.9375rem;
            line-height: 1.3;
        }
        .wba-location-address {
            font-size: 0.8125rem;
            opacity: 0.8;
            margin-top: 0.125rem;
        }
        .wba-location-link {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.75rem;
            color: rgb(59 130 246);
            text-decoration: none;
            margin-top: 0.375rem;
        }
        .wba-location-link:hover {
            text-decoration: underline;
        }
        .wba-message-outgoing .wba-location-link {
            color: rgb(254 243 199);
        }
        .wba-location-coords {
            font-size: 0.75rem;
            opacity: 0.7;
            direction: ltr;
        }

        /* Interactive Reply */
        .wba-interactive-reply {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-style: italic;
        }

        /* Unsupported Message */
        .wba-unsupported-message {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-style: italic;
            opacity: 0.7;
            color: rgb(107 114 128);
        }

        /* Document Card */
        .wba-document-card {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem;
            background: rgb(241 245 249);
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.15s;
            min-width: 220px;
            max-width: 300px;
        }
        .wba-document-card:hover {
            background: rgb(226 232 240);
        }
        .wba-document-loading {
            opacity: 0.7;
            pointer-events: none;
        }
        .dark .wba-document-card {
            background: rgb(51 65 85);
        }
        .dark .wba-document-card:hover {
            background: rgb(71 85 105);
        }
        .wba-document-icon {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 0.5rem;
            background: rgb(148 163 184);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .wba-document-icon.wba-document-pdf {
            background: rgb(239 68 68);
        }
        .wba-document-icon.wba-document-word {
            background: rgb(37 99 235);
        }
        .wba-document-icon.wba-document-excel {
            background: rgb(22 163 74);
        }
        .wba-document-icon.wba-document-powerpoint {
            background: rgb(234 88 12);
        }
        .wba-document-icon.wba-document-text {
            background: rgb(107 114 128);
        }
        .wba-document-info {
            flex: 1;
            min-width: 0;
        }
        .wba-document-name {
            font-size: 0.8125rem;
            font-weight: 600;
            color: rgb(15 23 42);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            direction: ltr;
            text-align: start;
        }
        .dark .wba-document-name {
            color: rgb(248 250 252);
        }
        .wba-document-meta {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.6875rem;
            color: rgb(100 116 139);
            margin-top: 0.125rem;
        }
        .dark .wba-document-meta {
            color: rgb(148 163 184);
        }
        .wba-document-ext {
            background: rgb(203 213 225);
            color: rgb(51 65 85);
            padding: 0.125rem 0.375rem;
            border-radius: 0.25rem;
            font-weight: 600;
            font-size: 0.625rem;
        }
        .dark .wba-document-ext {
            background: rgb(71 85 105);
            color: rgb(203 213 225);
        }
        .wba-document-action {
            color: rgb(100 116 139);
            flex-shrink: 0;
        }
        .dark .wba-document-action {
            color: rgb(148 163 184);
        }

        /* Document Preview Modal */
        .wba-document-preview {
            position: fixed;
            inset: 0;
            z-index: 100;
            background: rgb(0 0 0 / 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .wba-document-preview-content {
            background: white;
            border-radius: 0.75rem;
            width: 100%;
            max-width: 900px;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .dark .wba-document-preview-content {
            background: rgb(30 41 59);
        }
        .wba-document-preview-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid rgb(226 232 240);
        }
        .dark .wba-document-preview-header {
            border-bottom-color: rgb(51 65 85);
        }
        .wba-document-preview-title {
            font-weight: 600;
            font-size: 0.9375rem;
            color: rgb(15 23 42);
            direction: ltr;
        }
        .dark .wba-document-preview-title {
            color: rgb(248 250 252);
        }
        .wba-document-preview-body {
            flex: 1;
            overflow: auto;
            background: rgb(241 245 249);
        }
        .dark .wba-document-preview-body {
            background: rgb(15 23 42);
        }
        .wba-document-preview-body iframe,
        .wba-document-preview-body embed,
        .wba-document-preview-body object {
            width: 100%;
            height: 70vh;
            border: none;
        }
        .wba-document-preview-loading {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            color: rgb(100 116 139);
        }
        .dark .wba-document-preview-loading {
            color: rgb(148 163 184);
        }

        /* Reactions */
        [x-cloak] { display: none !important; }
        .wba-message-row {
            gap: 0.25rem;
            align-items: flex-end;
        }
        .wba-reaction-container {
            position: relative;
            flex-shrink: 0;
        }
        .wba-justify-end .wba-reaction-container {
            order: -1;
        }
        .wba-reaction-btn {
            width: 1.5rem;
            height: 1.5rem;
            border-radius: 50%;
            border: none;
            background: transparent;
            color: rgb(156 163 175);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.1s;
        }
        .wba-message-row:hover .wba-reaction-btn {
            opacity: 1;
        }
        .wba-reaction-btn:hover {
            background: rgb(241 245 249);
            color: rgb(107 114 128);
        }
        .dark .wba-reaction-btn {
            color: rgb(107 114 128);
        }
        .dark .wba-reaction-btn:hover {
            background: rgb(55 65 81);
            color: rgb(156 163 175);
        }
        .wba-emoji-picker {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            inset-inline-end: 100%;
            margin-inline-end: 0.5rem;
            display: flex;
            gap: 0.25rem;
            padding: 0.5rem;
            background: white;
            border-radius: 1.5rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            border: 1px solid rgb(226 232 240);
            z-index: 50;
        }
        .wba-justify-start .wba-emoji-picker {
            inset-inline-end: auto;
            inset-inline-start: 100%;
            margin-inline-end: 0;
            margin-inline-start: 0.5rem;
        }
        .dark .wba-emoji-picker {
            background: rgb(30 41 59);
            border-color: rgb(51 65 85);
        }
        .wba-emoji-btn {
            width: 2rem;
            height: 2rem;
            border-radius: 50%;
            border: none;
            background: transparent;
            cursor: pointer;
            font-size: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.1s, background 0.15s;
        }
        .wba-emoji-btn:hover {
            background: rgb(241 245 249);
            transform: scale(1.2);
        }
        .dark .wba-emoji-btn:hover {
            background: rgb(51 65 85);
        }
        .wba-emoji-btn-selected {
            background: rgb(219 234 254);
            box-shadow: 0 0 0 2px rgb(59 130 246);
        }
        .dark .wba-emoji-btn-selected {
            background: rgb(30 58 138);
            box-shadow: 0 0 0 2px rgb(96 165 250);
        }
        /* Reactions display - inside message bubble */
        .wba-reactions-display {
            display: flex;
            flex-wrap: wrap;
            gap: 0.25rem;
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px solid rgb(0 0 0 / 0.08);
        }
        .wba-message-outgoing .wba-reactions-display {
            border-top-color: rgb(255 255 255 / 0.15);
        }
        .dark .wba-message-incoming .wba-reactions-display {
            border-top-color: rgb(255 255 255 / 0.1);
        }
        .wba-reaction-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.125rem 0.375rem;
            border-radius: 9999px;
            font-size: 1.15rem;
            cursor: default;
            background: rgb(0 0 0 / 0.06);
            line-height: 1.25;
        }
        .wba-message-outgoing .wba-reaction-badge {
            background: rgb(255 255 255 / 0.2);
        }
        .dark .wba-message-incoming .wba-reaction-badge {
            background: rgb(255 255 255 / 0.1);
        }
        .wba-reaction-emojis {
            display: inline-flex;
            gap: 0.125rem;
        }
        .wba-reaction-count {
            font-size: 0.6875rem;
            font-weight: 500;
            opacity: 0.7;
            margin-inline-start: 0.125rem;
        }

        /* Utilities */
        .wba-flex { display: flex; }
        .wba-flex-col { flex-direction: column; }
        .wba-flex-1 { flex: 1; }
        .wba-items-center { align-items: center; }
        .wba-justify-between { justify-content: space-between; }
        .wba-justify-start { justify-content: flex-start; }
        .wba-justify-end { justify-content: flex-end; }
        .wba-gap-1 { gap: 0.25rem; }
        .wba-gap-2 { gap: 0.5rem; }
        .wba-gap-3 { gap: 0.75rem; }
        .wba-min-w-0 { min-width: 0; }
        .wba-shrink-0 { flex-shrink: 0; }
        .wba-truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .wba-text-center { text-align: center; }
        .wba-p-6 { padding: 1.5rem; }
        .wba-space-y-1 > * + * { margin-top: 0.25rem; }
        .wba-space-y-3 > * + * { margin-top: 0.75rem; }
    </style>
    {{-- Main container with polling fallback when Echo is not used --}}
    <div
        style="width: 100%;"
        dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
        @if (!$this->isEchoDriver() && $this->isRealtimeEnabled())
            wire:poll.{{ $this->getPollingInterval() }}s="loadChats"
        @endif
    >
        {{-- Queue worker health warning (shown only when pending jobs look abandoned) --}}
        @if ($this->isQueueWorkerStale())
            <div class="wba-queue-warning" role="alert">
                <svg class="wba-queue-warning-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                </svg>
                <div>
                    <p class="wba-queue-warning-title">{{ __('wba-filament::chat_center.queue_worker_warning_title') }}</p>
                    <p class="wba-queue-warning-body">{{ __('wba-filament::chat_center.queue_worker_warning_body') }}</p>
                </div>
            </div>
        @endif

        <div class="wba-chat-layout">
            {{-- Chats list --}}
            <div class="wba-chat-section">
                <div class="wba-chat-header">
                    <div class="wba-flex wba-items-center wba-justify-between">
                        <h3 class="wba-chat-header-title">
                            {{ __('wba-filament::chat_center.conversations') }}
                        </h3>
                        <x-filament::icon-button
                            icon="heroicon-m-arrow-path"
                            wire:click="loadChats(true)"
                            :tooltip="__('wba-filament::wba.actions.refresh')"
                        />
                    </div>
                    <x-filament::input.wrapper>
                        <x-filament::input
                            type="text"
                            wire:model.live.debounce.400ms="chatSearch"
                            :placeholder="__('wba-filament::chat_center.search_placeholder')"
                        />
                    </x-filament::input.wrapper>

                    {{-- Filter Tabs --}}
                    <div class="wba-filter-tabs">
                        <button
                            wire:click="setChatFilter('all')"
                            class="wba-filter-tab {{ $chatFilter === 'all' ? 'active' : '' }}"
                        >
                            {{ __('wba-filament::chat_center.filter_all') }}
                        </button>
                        <button
                            wire:click="setChatFilter('unread')"
                            class="wba-filter-tab {{ $chatFilter === 'unread' ? 'active' : '' }}"
                        >
                            {{ __('wba-filament::chat_center.filter_unread') }}
                            @php
                                $totalUnread = \Asimnet\WbaFilament\Models\WbaConversation::getTotalUnreadCount();
                            @endphp
                            @if ($totalUnread > 0)
                                <span class="wba-filter-badge">{{ $totalUnread }}</span>
                            @endif
                        </button>
                    </div>
                </div>

                <div class="wba-chat-list wba-flex-1">
                    @if ($isLoadingChats)
                        <div class="wba-p-6 wba-text-center">
                            <x-filament::loading-indicator style="width: 1.25rem; height: 1.25rem; margin: 0 auto 0.5rem;" />
                            <span class="wba-chat-preview">{{ __('wba-filament::chat_center.loading_chats') }}</span>
                        </div>
                    @elseif (empty($chats))
                        <div class="wba-p-6 wba-text-center wba-chat-preview">
                            @if ($chatFilter === 'unread')
                                {{ __('wba-filament::chat_center.no_unread_conversations') }}
                            @else
                                {{ __('wba-filament::chat_center.no_conversations') }}
                            @endif
                        </div>
                    @else
                        @foreach ($this->filteredChats as $chat)
                            <button
                                wire:key="chat-{{ $chat['phone'] }}"
                                wire:click="selectChat('{{ $chat['phone'] }}')"
                                class="wba-chat-item {{ $selectedPhone === $chat['phone'] ? 'selected' : '' }}"
                            >
                                @php
                                    $avatarColor = abs(crc32($chat['phone'])) % 8;
                                    $hasContactName = $chat['displayName'] !== $chat['phone'];
                                    $avatarUrl = $chat['avatarUrl'] ?? null;
                                @endphp
                                <div class="wba-avatar {{ $avatarUrl ? '' : 'wba-avatar-'.$avatarColor }}">
                                    @if ($avatarUrl)
                                        <img src="{{ $avatarUrl }}" alt="{{ $chat['displayName'] }}" loading="lazy" />
                                    @elseif ($hasContactName)
                                        {{ mb_substr($chat['displayName'], 0, 2) }}
                                    @else
                                        <x-filament::icon icon="heroicon-s-user" style="width: 1.25rem; height: 1.25rem;" />
                                    @endif
                                </div>
                                <div class="wba-flex-1 wba-min-w-0 wba-space-y-1">
                                    <div class="wba-flex wba-items-center wba-justify-between wba-gap-2">
                                        <p class="wba-chat-name wba-truncate">{{ $chat['displayName'] }}</p>
                                        @if ($chat['lastMessageAt'])
                                            <span class="wba-chat-time wba-shrink-0">{{ $chat['lastMessageAt'] }}</span>
                                        @endif
                                    </div>
                                    <p class="wba-chat-preview wba-truncate">
                                        @if ($chat['direction'] === 'outgoing')
                                            <span style="opacity: 0.6">↩</span>
                                        @endif
                                        {{ $chat['lastMessage'] }}
                                    </p>
                                </div>
                                @if (($chat['unreadCount'] ?? 0) > 0)
                                    <span class="wba-unread-badge">{{ $chat['unreadCount'] }}</span>
                                @endif
                            </button>
                        @endforeach

                        {{-- Load More Button --}}
                        @if ($hasMoreChats)
                            <div class="wba-load-more-chats">
                                <button
                                    wire:click="loadMoreChats"
                                    wire:loading.attr="disabled"
                                    wire:target="loadMoreChats"
                                    class="wba-load-more-btn"
                                >
                                    <span wire:loading.remove wire:target="loadMoreChats">
                                        {{ __('wba-filament::chat_center.load_more_chats') }}
                                    </span>
                                    <span wire:loading wire:target="loadMoreChats" class="wba-flex wba-items-center wba-gap-2">
                                        <x-filament::loading-indicator style="width: 1rem; height: 1rem;" />
                                        {{ __('wba-filament::chat_center.loading') }}
                                    </span>
                                </button>
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Conversation --}}
            <div class="wba-chat-section">
                @if ($selectedChat)
                    {{-- Loading overlay - only show for manual actions, not polling --}}
                    <div wire:loading.flex wire:target="selectChat, loadMessages(true)" class="wba-loading-overlay">
                        <div class="wba-text-center">
                            <x-filament::loading-indicator style="width: 2rem; height: 2rem; margin: 0 auto 0.75rem;" />
                            <span class="wba-loading-text">{{ __('wba-filament::chat_center.loading_messages') }}</span>
                        </div>
                    </div>

                    {{-- Chat header --}}
                    @php
                        $headerAvatarColor = abs(crc32($selectedChat['phone'])) % 8;
                        $headerHasContactName = $selectedChat['displayName'] !== $selectedChat['phone'];
                        $headerAvatarUrl = $selectedChat['avatarUrl'] ?? null;
                        $headerContactUrl = $selectedChat['contactUrl'] ?? null;
                    @endphp
                    <div class="wba-chat-header" x-data="{ showSearch: false }">
                        <div class="wba-chat-header-row">
                            @if ($headerContactUrl)
                                <a href="{{ $headerContactUrl }}" target="_blank" rel="noopener noreferrer" class="wba-avatar wba-avatar-link {{ $headerAvatarUrl ? '' : 'wba-avatar-'.$headerAvatarColor }}">
                                    @if ($headerAvatarUrl)
                                        <img src="{{ $headerAvatarUrl }}" alt="{{ $selectedChat['displayName'] }}" />
                                    @elseif ($headerHasContactName)
                                        {{ mb_substr($selectedChat['displayName'], 0, 2) }}
                                    @else
                                        <x-filament::icon icon="heroicon-s-user" style="width: 1.25rem; height: 1.25rem;" />
                                    @endif
                                </a>
                            @else
                                <div class="wba-avatar {{ $headerAvatarUrl ? '' : 'wba-avatar-'.$headerAvatarColor }}">
                                    @if ($headerAvatarUrl)
                                        <img src="{{ $headerAvatarUrl }}" alt="{{ $selectedChat['displayName'] }}" />
                                    @elseif ($headerHasContactName)
                                        {{ mb_substr($selectedChat['displayName'], 0, 2) }}
                                    @else
                                        <x-filament::icon icon="heroicon-s-user" style="width: 1.25rem; height: 1.25rem;" />
                                    @endif
                                </div>
                            @endif
                            <div class="wba-contact-info">
                                @if (!empty($selectedChat['contactUrl']))
                                    <a href="{{ $selectedChat['contactUrl'] }}" target="_blank" rel="noopener noreferrer" class="wba-contact-name wba-contact-link">{{ $selectedChat['displayName'] }}</a>
                                @else
                                    <p class="wba-contact-name">{{ $selectedChat['displayName'] }}</p>
                                @endif
                                <p class="wba-contact-phone">{{ $selectedChat['phone'] }}</p>
                            </div>
                            {{-- Service Window Indicator --}}
                            <div class="wba-service-window {{ ($selectedChat['serviceWindowOpen'] ?? false) ? 'wba-service-window-open' : 'wba-service-window-closed' }}"
                                 title="{{ ($selectedChat['serviceWindowOpen'] ?? false) ? __('wba-filament::chat_center.free_messaging') : __('wba-filament::chat_center.service_window_closed_hint') }}">
                                @if ($selectedChat['serviceWindowOpen'] ?? false)
                                    <x-filament::icon icon="heroicon-s-clock" class="wba-service-window-icon" />
                                    <span class="wba-service-window-text">{{ __('wba-filament::chat_center.service_window_expires', ['time' => $selectedChat['serviceWindowExpires']]) }}</span>
                                @else
                                    <x-filament::icon icon="heroicon-s-lock-closed" class="wba-service-window-icon" />
                                    <span class="wba-service-window-text">{{ __('wba-filament::chat_center.template_required') }}</span>
                                @endif
                            </div>
                            <div class="wba-header-actions">
                                <x-filament::icon-button
                                    icon="heroicon-m-magnifying-glass"
                                    x-on:click="showSearch = !showSearch; if(showSearch) $nextTick(() => $refs.messageSearchInput.focus())"
                                    :tooltip="__('wba-filament::chat_center.search_messages')"
                                    ::class="showSearch ? 'wba-search-active' : ''"
                                />
                                <x-filament::icon-button
                                    icon="heroicon-m-arrow-path"
                                    wire:click="loadMessages(true)"
                                    :tooltip="__('wba-filament::chat_center.refresh_messages')"
                                />
                            </div>
                        </div>
                        {{-- Message Search --}}
                        <div
                            x-show="showSearch"
                            x-collapse
                            class="wba-message-search"
                        >
                            <div class="wba-message-search-input-wrapper">
                                <x-filament::icon icon="heroicon-m-magnifying-glass" class="wba-message-search-icon" />
                                <input
                                    type="text"
                                    x-ref="messageSearchInput"
                                    wire:model.live.debounce.300ms="messageSearch"
                                    placeholder="{{ __('wba-filament::chat_center.search_in_messages') }}"
                                    class="wba-message-search-input"
                                />
                                @if ($messageSearch)
                                    <button
                                        type="button"
                                        wire:click="clearMessageSearch"
                                        class="wba-message-search-clear"
                                    >
                                        <x-filament::icon icon="heroicon-m-x-mark" style="width: 1rem; height: 1rem;" />
                                    </button>
                                @endif
                            </div>
                            @if ($messageSearch)
                                <div class="wba-message-search-count">
                                    {{ trans_choice('wba-filament::chat_center.search_results_count', count($this->filteredMessages), ['count' => count($this->filteredMessages)]) }}
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Messages area - with optional polling for selected conversation --}}
                    <div
                        id="chatMessages"
                        class="wba-messages-area wba-flex-1"
                        @if (!$this->isEchoDriver() && $this->isRealtimeEnabled())
                            wire:poll.{{ $this->getPollingInterval() }}s="loadMessages"
                        @endif
                    >
                        @if ($isLoadingMessages)
                            <div class="wba-text-center wba-chat-preview">
                                <x-filament::loading-indicator style="width: 1.25rem; height: 1.25rem; margin: 0 auto 0.5rem;" />
                                {{ __('wba-filament::chat_center.loading_messages') }}
                            </div>
                        @elseif (blank($messages))
                            <div class="wba-text-center wba-chat-preview">
                                {{ __('wba-filament::chat_center.no_messages') }}
                            </div>
                        @elseif ($messageSearch && blank($this->filteredMessages))
                            <div class="wba-text-center wba-chat-preview">
                                <x-filament::icon icon="heroicon-o-magnifying-glass" style="width: 2rem; height: 2rem; margin: 0 auto 0.5rem; opacity: 0.5;" />
                                {{ __('wba-filament::chat_center.no_search_results') }}
                            </div>
                        @else
                            <div class="wba-space-y-3">
                                {{-- Load older messages button --}}
                                @if ($hasMoreMessages && !$messageSearch)
                                    <div class="wba-load-more-container">
                                        <button
                                            type="button"
                                            wire:click="loadOlderMessages"
                                            wire:loading.attr="disabled"
                                            wire:target="loadOlderMessages"
                                            class="wba-load-more-btn"
                                        >
                                            <span wire:loading.remove wire:target="loadOlderMessages">
                                                <x-filament::icon icon="heroicon-m-arrow-up" style="width: 1rem; height: 1rem;" />
                                                {{ __('wba-filament::chat_center.load_older_messages') }}
                                            </span>
                                            <span wire:loading wire:target="loadOlderMessages">
                                                <x-filament::loading-indicator style="width: 1rem; height: 1rem;" />
                                                {{ __('wba-filament::chat_center.loading_messages') }}
                                            </span>
                                        </button>
                                    </div>
                                @endif

                                @foreach ($this->filteredMessages as $message)
                                    {{-- Skip hidden messages (e.g., individual album images) --}}
                                    @if ($message['hidden'] ?? false)
                                        @continue
                                    @endif

                                    @php
                                        $outgoing = $message['fromMe'] ?? false;
                                        $reactions = !empty($message['waba_message_id']) ? $this->getReactionsForMessage($message['waba_message_id']) : [];
                                        $hasReactions = !empty($reactions);
                                        // Group reactions by emoji for WhatsApp-style display
                                        $groupedReactions = [];
                                        $myReactionEmoji = null; // Admin's current reaction
                                        foreach ($reactions as $reaction) {
                                            $emoji = $reaction['emoji'];
                                            if (!isset($groupedReactions[$emoji])) {
                                                $groupedReactions[$emoji] = ['count' => 0, 'names' => []];
                                            }
                                            $groupedReactions[$emoji]['count']++;
                                            if ($reaction['direction'] === 'outgoing') {
                                                $myReactionEmoji = $emoji; // Track admin's reaction
                                                $groupedReactions[$emoji]['names'][] = __('wba-filament::chat_center.you');
                                            } elseif ($reaction['reactor_name']) {
                                                $groupedReactions[$emoji]['names'][] = $reaction['reactor_name'];
                                            } else {
                                                $groupedReactions[$emoji]['names'][] = __('wba-filament::chat_center.user');
                                            }
                                        }
                                    @endphp
                                    <div class="wba-flex wba-message-row {{ $outgoing ? 'wba-justify-start' : 'wba-justify-end' }}">
                                        <div class="wba-message {{ $outgoing ? 'wba-message-outgoing' : 'wba-message-incoming' }} {{ $hasReactions ? 'has-reactions' : '' }}">
                                            @if ($message['type'] === 'album' && !empty($message['albumImages']))
                                                {{-- Photo Album Grid --}}
                                                <div class="wba-album-grid wba-album-{{ count($message['albumImages']) }}">
                                                    @foreach ($message['albumImages'] as $albumImage)
                                                        <div
                                                            class="wba-album-item"
                                                            wire:click="openLightbox('{{ $albumImage['mediaId'] }}')"
                                                            title="{{ __('wba-filament::chat_center.click_to_view') }}"
                                                            x-data="{
                                                                loading: false,
                                                                loaded: false,
                                                                error: false,
                                                                thumb: null,
                                                                async loadThumb() {
                                                                    if (this.loading || this.loaded) return;
                                                                    this.loading = true;
                                                                    try {
                                                                        this.thumb = await $wire.getMediaThumbnail('{{ $albumImage['mediaId'] }}');
                                                                        if (this.thumb) this.loaded = true;
                                                                        else this.error = true;
                                                                    } catch (e) {
                                                                        this.error = true;
                                                                    }
                                                                    this.loading = false;
                                                                }
                                                            }"
                                                            x-intersect.once="loadThumb()"
                                                        >
                                                            <template x-if="loaded && thumb">
                                                                <img :src="thumb" alt="" style="width: 100%; height: 100%; object-fit: cover;" />
                                                            </template>
                                                            <div x-show="loading" class="wba-album-placeholder">
                                                                <x-filament::loading-indicator style="width: 1.25rem; height: 1.25rem;" />
                                                            </div>
                                                            <div x-show="!loading && !loaded" class="wba-album-placeholder">
                                                                <x-filament::icon icon="heroicon-o-photo" style="width: 1.5rem; height: 1.5rem;" />
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <div class="wba-album-label">
                                                    <x-filament::icon icon="heroicon-o-squares-2x2" style="width: 0.875rem; height: 0.875rem;" />
                                                    {{ __('wba-filament::chat_center.photo_album') }} ({{ count($message['albumImages']) }})
                                                </div>
                                            @elseif ($message['type'] === 'image' && !empty($message['mediaId']))
                                                {{-- Image thumbnail with lazy loading --}}
                                                <div
                                                    class="wba-media-thumbnail"
                                                    wire:click="openLightbox('{{ $message['mediaId'] }}')"
                                                    title="{{ __('wba-filament::chat_center.click_to_view') }}"
                                                    x-data="{
                                                        loading: false,
                                                        loaded: false,
                                                        error: false,
                                                        thumb: null,
                                                        async loadThumb() {
                                                            if (this.loading || this.loaded) return;
                                                            this.loading = true;
                                                            try {
                                                                this.thumb = await $wire.getMediaThumbnail('{{ $message['mediaId'] }}');
                                                                if (this.thumb) this.loaded = true;
                                                                else this.error = true;
                                                            } catch (e) {
                                                                this.error = true;
                                                            }
                                                            this.loading = false;
                                                        }
                                                    }"
                                                    x-intersect.once="loadThumb()"
                                                >
                                                    {{-- Show actual image when loaded --}}
                                                    <template x-if="loaded && thumb">
                                                        <img :src="thumb" alt="" style="width: 100%; height: 100%; object-fit: cover;" />
                                                    </template>

                                                    {{-- Loading state --}}
                                                    <div x-show="loading" class="wba-media-placeholder">
                                                        <x-filament::loading-indicator style="width: 1.5rem; height: 1.5rem;" />
                                                    </div>

                                                    {{-- Placeholder (before load or on error) --}}
                                                    <div x-show="!loading && !loaded" class="wba-media-placeholder">
                                                        <x-filament::icon icon="heroicon-o-photo" style="width: 2.5rem; height: 2.5rem;" />
                                                        <span>{{ __('wba-filament::chat_center.tap_to_view') }}</span>
                                                    </div>
                                                </div>
                                                @if ($message['body'])
                                                    <div style="white-space: pre-wrap; margin-top: 0.5rem;">{!! $this->formatMessageBody($message['body']) !!}</div>
                                                @endif
                                            @elseif ($message['type'] === 'video' && !empty($message['mediaId']))
                                                {{-- Video Player with lazy loading --}}
                                                <div
                                                    class="wba-video-container"
                                                    x-data="{
                                                        loading: false,
                                                        loaded: false,
                                                        playing: false,
                                                        videoSrc: null,
                                                        error: false,
                                                        async loadVideo() {
                                                            if (this.loaded || this.loading) return;
                                                            this.loading = true;
                                                            try {
                                                                const url = await $wire.getMediaThumbnail('{{ $message['mediaId'] }}');
                                                                if (url) {
                                                                    this.videoSrc = url;
                                                                    this.loaded = true;
                                                                } else {
                                                                    this.error = true;
                                                                }
                                                            } catch (e) {
                                                                console.error('Failed to load video:', e);
                                                                this.error = true;
                                                            }
                                                            this.loading = false;
                                                        },
                                                        togglePlay() {
                                                            const video = this.$refs.videoEl;
                                                            if (video) {
                                                                if (video.paused) {
                                                                    video.play();
                                                                    this.playing = true;
                                                                } else {
                                                                    video.pause();
                                                                    this.playing = false;
                                                                }
                                                            }
                                                        },
                                                        openFullscreen() {
                                                            const video = this.$refs.videoEl;
                                                            if (video) {
                                                                if (video.requestFullscreen) {
                                                                    video.requestFullscreen();
                                                                } else if (video.webkitRequestFullscreen) {
                                                                    video.webkitRequestFullscreen();
                                                                } else if (video.webkitEnterFullscreen) {
                                                                    video.webkitEnterFullscreen();
                                                                }
                                                            }
                                                        }
                                                    }"
                                                    x-intersect.once="loadVideo()"
                                                >
                                                    {{-- Video element when loaded --}}
                                                    <template x-if="loaded && videoSrc">
                                                        <div class="wba-video-wrapper">
                                                            <video
                                                                x-ref="videoEl"
                                                                :src="videoSrc"
                                                                class="wba-video-player"
                                                                preload="metadata"
                                                                playsinline
                                                                x-on:play="playing = true"
                                                                x-on:pause="playing = false"
                                                                x-on:ended="playing = false"
                                                                controls
                                                            ></video>
                                                            {{-- Play overlay (only shows when paused and video ready) --}}
                                                            <div
                                                                class="wba-video-play-overlay"
                                                                x-show="!playing"
                                                                x-on:click="togglePlay()"
                                                            >
                                                                <div class="wba-video-play-btn">
                                                                    <x-filament::icon icon="heroicon-s-play" style="width: 2rem; height: 2rem;" />
                                                                </div>
                                                            </div>
                                                            {{-- Fullscreen button --}}
                                                            <button
                                                                type="button"
                                                                class="wba-video-fullscreen-btn"
                                                                x-on:click="openFullscreen()"
                                                                title="{{ __('wba-filament::chat_center.fullscreen') }}"
                                                            >
                                                                <x-filament::icon icon="heroicon-o-arrows-pointing-out" style="width: 1rem; height: 1rem;" />
                                                            </button>
                                                        </div>
                                                    </template>

                                                    {{-- Loading state --}}
                                                    <div x-show="loading" class="wba-video-placeholder">
                                                        <x-filament::loading-indicator style="width: 1.5rem; height: 1.5rem;" />
                                                        <span>{{ __('wba-filament::chat_center.loading_video') }}</span>
                                                    </div>

                                                    {{-- Initial placeholder (before load) --}}
                                                    <div x-show="!loading && !loaded && !error" class="wba-video-placeholder">
                                                        <x-filament::icon icon="heroicon-o-video-camera" style="width: 2.5rem; height: 2.5rem;" />
                                                        <span>{{ __('wba-filament::chat_center.video') }}</span>
                                                    </div>

                                                    {{-- Error state --}}
                                                    <div x-show="error" class="wba-video-placeholder wba-video-error">
                                                        <x-filament::icon icon="heroicon-o-exclamation-triangle" style="width: 2rem; height: 2rem;" />
                                                        <span>{{ __('wba-filament::chat_center.video_load_failed') }}</span>
                                                    </div>
                                                </div>
                                                @if ($message['body'])
                                                    <div style="white-space: pre-wrap; margin-top: 0.5rem;">{!! $this->formatMessageBody($message['body']) !!}</div>
                                                @endif
                                            @elseif ($message['type'] === 'audio' && !empty($message['mediaId']))
                                                {{-- Audio Player --}}
                                                <div
                                                    x-data="{
                                                        loading: false,
                                                        loaded: false,
                                                        playing: false,
                                                        audioSrc: null,
                                                        audio: null,
                                                        duration: 0,
                                                        currentTime: 0,
                                                        progress: 0,
                                                        async loadAudio() {
                                                            if (this.loading || this.loaded) return;
                                                            this.loading = true;
                                                            try {
                                                                this.audioSrc = await $wire.getMediaThumbnail('{{ $message['mediaId'] }}');
                                                                if (this.audioSrc) {
                                                                    this.audio = new Audio(this.audioSrc);
                                                                    this.audio.addEventListener('loadedmetadata', () => {
                                                                        this.duration = this.audio.duration;
                                                                        this.loaded = true;
                                                                    });
                                                                    this.audio.addEventListener('timeupdate', () => {
                                                                        this.currentTime = this.audio.currentTime;
                                                                        this.progress = (this.currentTime / this.duration) * 100;
                                                                    });
                                                                    this.audio.addEventListener('ended', () => {
                                                                        this.playing = false;
                                                                        this.currentTime = 0;
                                                                        this.progress = 0;
                                                                    });
                                                                }
                                                            } catch (e) {
                                                                console.error('Audio load failed:', e);
                                                            }
                                                            this.loading = false;
                                                        },
                                                        togglePlay() {
                                                            if (!this.audio) return;
                                                            if (this.playing) {
                                                                this.audio.pause();
                                                            } else {
                                                                this.audio.play();
                                                            }
                                                            this.playing = !this.playing;
                                                        },
                                                        seek(e) {
                                                            if (!this.audio || !this.duration) return;
                                                            const rect = e.target.getBoundingClientRect();
                                                            const x = e.clientX - rect.left;
                                                            const percent = x / rect.width;
                                                            this.audio.currentTime = percent * this.duration;
                                                        },
                                                        formatTime(seconds) {
                                                            if (!seconds || isNaN(seconds)) return '0:00';
                                                            const mins = Math.floor(seconds / 60);
                                                            const secs = Math.floor(seconds % 60);
                                                            return mins + ':' + secs.toString().padStart(2, '0');
                                                        }
                                                    }"
                                                    x-init="loadAudio()"
                                                    class="wba-audio-player"
                                                >
                                                    {{-- Loading state --}}
                                                    <template x-if="loading">
                                                        <div class="wba-audio-loading">
                                                            <x-filament::loading-indicator style="width: 1.25rem; height: 1.25rem;" />
                                                            <span>{{ __('wba-filament::chat_center.loading_audio') }}</span>
                                                        </div>
                                                    </template>

                                                    {{-- Player --}}
                                                    <template x-if="loaded && !loading">
                                                        <button type="button" class="wba-audio-btn" @click="togglePlay()">
                                                            <x-filament::icon x-show="!playing" icon="heroicon-s-play" style="width: 1.25rem; height: 1.25rem;" />
                                                            <x-filament::icon x-show="playing" icon="heroicon-s-pause" style="width: 1.25rem; height: 1.25rem;" />
                                                        </button>
                                                    </template>
                                                    <template x-if="loaded && !loading">
                                                        <div class="wba-audio-content">
                                                            <div class="wba-audio-bar" @click="seek($event)">
                                                                <div class="wba-audio-progress" :style="'width: ' + progress + '%'"></div>
                                                            </div>
                                                            <div class="wba-audio-time">
                                                                <span x-text="formatTime(currentTime)"></span> / <span x-text="formatTime(duration)"></span>
                                                            </div>
                                                        </div>
                                                    </template>

                                                    {{-- Error/Not loaded state --}}
                                                    <template x-if="!loading && !loaded && !audioSrc">
                                                        <div class="wba-audio-loading" @click="loadAudio()">
                                                            <x-filament::icon icon="heroicon-o-musical-note" style="width: 1.5rem; height: 1.5rem;" />
                                                            <span>{{ __('wba-filament::chat_center.tap_to_load') }}</span>
                                                        </div>
                                                    </template>
                                                </div>
                                            @elseif ($message['type'] === 'document' && !empty($message['mediaId']))
                                                {{-- Document with download/preview --}}
                                                @php
                                                    $filename = $message['filename'] ?? $message['body'] ?? __('wba-filament::chat_center.document');
                                                    $mimeType = $message['mimeType'] ?? 'application/octet-stream';
                                                    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

                                                    // Determine document type for styling
                                                    $docTypeClass = match (true) {
                                                        $mimeType === 'application/pdf' || $extension === 'pdf' => 'wba-document-pdf',
                                                        in_array($mimeType, ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']) || in_array($extension, ['doc', 'docx']) => 'wba-document-word',
                                                        in_array($mimeType, ['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']) || in_array($extension, ['xls', 'xlsx']) => 'wba-document-excel',
                                                        in_array($mimeType, ['application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation']) || in_array($extension, ['ppt', 'pptx']) => 'wba-document-powerpoint',
                                                        $mimeType === 'text/plain' || $extension === 'txt' => 'wba-document-text',
                                                        default => '',
                                                    };

                                                    $isPdf = str_contains($docTypeClass, 'pdf');
                                                    $displayExtension = $extension ?: ($isPdf ? 'pdf' : 'file');
                                                @endphp
                                                <div
                                                    class="wba-document-card"
                                                    wire:click="openDocument('{{ $message['mediaId'] }}', '{{ addslashes($filename) }}', '{{ $mimeType }}')"
                                                    wire:loading.class="wba-document-loading"
                                                    wire:target="openDocument('{{ $message['mediaId'] }}')"
                                                >
                                                    <div class="wba-document-icon {{ $docTypeClass }}">
                                                        @if ($isPdf)
                                                            <x-filament::icon icon="heroicon-o-document-text" style="width: 1.5rem; height: 1.5rem;" />
                                                        @else
                                                            <x-filament::icon icon="heroicon-o-document-arrow-down" style="width: 1.5rem; height: 1.5rem;" />
                                                        @endif
                                                    </div>
                                                    <div class="wba-document-info">
                                                        <div class="wba-document-name">{{ $filename }}</div>
                                                        <div class="wba-document-meta">
                                                            <span class="wba-document-ext">{{ strtoupper($displayExtension) }}</span>
                                                            @if ($isPdf)
                                                                <span>{{ __('wba-filament::chat_center.tap_to_preview') }}</span>
                                                            @else
                                                                <span>{{ __('wba-filament::chat_center.tap_to_download') }}</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="wba-document-action" wire:loading.remove wire:target="openDocument('{{ $message['mediaId'] }}')">
                                                        @if ($isPdf)
                                                            <x-filament::icon icon="heroicon-m-eye" style="width: 1.25rem; height: 1.25rem;" />
                                                        @else
                                                            <x-filament::icon icon="heroicon-m-arrow-down-tray" style="width: 1.25rem; height: 1.25rem;" />
                                                        @endif
                                                    </div>
                                                    <div wire:loading wire:target="openDocument('{{ $message['mediaId'] }}')">
                                                        <x-filament::loading-indicator style="width: 1.25rem; height: 1.25rem;" />
                                                    </div>
                                                </div>
                                                @if ($message['body'] && $message['body'] !== $filename)
                                                    <div style="white-space: pre-wrap; margin-top: 0.5rem; font-size: 0.875rem;">{!! $this->formatMessageBody($message['body']) !!}</div>
                                                @endif
                                            @elseif ($message['type'] === 'sticker' && !empty($message['mediaId']))
                                                {{-- Sticker - displayed directly --}}
                                                <div
                                                    class="wba-sticker"
                                                    x-data="{
                                                        loading: false,
                                                        loaded: false,
                                                        error: false,
                                                        stickerUrl: null,
                                                        async loadSticker() {
                                                            if (this.loading || this.loaded) return;
                                                            this.loading = true;
                                                            try {
                                                                this.stickerUrl = await $wire.getMediaThumbnail('{{ $message['mediaId'] }}');
                                                                if (this.stickerUrl) this.loaded = true;
                                                                else this.error = true;
                                                            } catch (e) {
                                                                this.error = true;
                                                            }
                                                            this.loading = false;
                                                        }
                                                    }"
                                                    x-intersect.once="loadSticker()"
                                                >
                                                    {{-- Show sticker when loaded --}}
                                                    <template x-if="loaded && stickerUrl">
                                                        <img :src="stickerUrl" alt="{{ __('wba-filament::chat_center.sticker') }}" class="wba-sticker-img" />
                                                    </template>

                                                    {{-- Loading state --}}
                                                    <div x-show="loading" class="wba-sticker-loading">
                                                        <x-filament::loading-indicator style="width: 1.5rem; height: 1.5rem;" />
                                                    </div>

                                                    {{-- Error/placeholder state --}}
                                                    <div x-show="!loading && !loaded" class="wba-sticker-placeholder">
                                                        <x-filament::icon icon="heroicon-o-face-smile" style="width: 2rem; height: 2rem;" />
                                                    </div>
                                                </div>
                                            @elseif ($message['type'] === 'location')
                                                {{-- Location message --}}
                                                @php
                                                    $location = $message['location'] ?? [];
                                                    $lat = $location['latitude'] ?? null;
                                                    $lng = $location['longitude'] ?? null;
                                                    $locationName = $location['name'] ?? null;
                                                    $locationAddress = $location['address'] ?? null;
                                                    $mapsUrl = ($lat && $lng) ? "https://www.google.com/maps?q={$lat},{$lng}" : null;
                                                @endphp
                                                <div class="wba-location-card">
                                                    <div class="wba-location-icon">
                                                        <x-filament::icon icon="heroicon-o-map-pin" style="width: 1.5rem; height: 1.5rem;" />
                                                    </div>
                                                    <div class="wba-location-info">
                                                        @if ($locationName)
                                                            <div class="wba-location-name">{{ $locationName }}</div>
                                                        @endif
                                                        @if ($locationAddress)
                                                            <div class="wba-location-address">{{ $locationAddress }}</div>
                                                        @endif
                                                        @if ($mapsUrl)
                                                            <a href="{{ $mapsUrl }}" target="_blank" class="wba-location-link">
                                                                {{ __('wba-filament::chat_center.view_on_map') }}
                                                                <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" style="width: 0.875rem; height: 0.875rem;" />
                                                            </a>
                                                        @elseif ($message['body'])
                                                            <div class="wba-location-coords">{{ $message['body'] }}</div>
                                                        @endif
                                                    </div>
                                                </div>
                                            @elseif (in_array($message['type'], ['interactive', 'button']))
                                                {{-- Interactive/Button reply message --}}
                                                <div class="wba-interactive-reply">
                                                    <x-filament::icon icon="heroicon-o-chat-bubble-left-right" style="width: 1rem; height: 1rem; opacity: 0.6;" />
                                                    <span>{{ $message['body'] }}</span>
                                                </div>
                                            @elseif ($message['type'] === 'contacts')
                                                {{-- Contact Cards - Full WhatsApp Contact Support --}}
                                                @php
                                                    $contacts = $message['contacts'] ?? [];
                                                @endphp
                                                @forelse ($contacts as $contactIndex => $contact)
                                                    @php
                                                        // Name fields
                                                        $nameData = data_get($contact, 'name', []);
                                                        $formattedName = data_get($nameData, 'formatted_name');
                                                        $firstName = data_get($nameData, 'first_name');
                                                        $lastName = data_get($nameData, 'last_name');
                                                        $middleName = data_get($nameData, 'middle_name');
                                                        $prefix = data_get($nameData, 'prefix');
                                                        $suffix = data_get($nameData, 'suffix');
                                                        $displayName = $formattedName ?? trim("$prefix $firstName $middleName $lastName $suffix") ?: $message['body'];

                                                        // Organization
                                                        $orgData = data_get($contact, 'org', []);
                                                        $company = data_get($orgData, 'company');
                                                        $department = data_get($orgData, 'department');
                                                        $title = data_get($orgData, 'title');

                                                        // Contact details
                                                        $phones = data_get($contact, 'phones', []);
                                                        $emails = data_get($contact, 'emails', []);
                                                        $addresses = data_get($contact, 'addresses', []);
                                                        $urls = data_get($contact, 'urls', []);
                                                        $birthday = data_get($contact, 'birthday');

                                                        // Get initials for avatar
                                                        $initials = mb_substr($firstName ?: $displayName, 0, 1) . mb_substr($lastName ?: '', 0, 1);
                                                        $initials = mb_strtoupper($initials ?: mb_substr($displayName, 0, 2));
                                                    @endphp
                                                    <div class="wba-contact-card-full" x-data="{ expanded: false }">
                                                        {{-- Main contact header --}}
                                                        <div class="wba-contact-card-header" x-on:click="expanded = !expanded">
                                                            <div class="wba-contact-card-avatar">
                                                                {{ $initials }}
                                                            </div>
                                                            <div class="wba-contact-card-main">
                                                                <div class="wba-contact-card-label">{{ __('wba-filament::chat_center.contact') }}</div>
                                                                <div class="wba-contact-card-name">{{ $displayName }}</div>
                                                                @if ($title || $company)
                                                                    <div class="wba-contact-card-subtitle">
                                                                        {{ $title }}{{ $title && $company ? ' · ' : '' }}{{ $company }}
                                                                    </div>
                                                                @endif
                                                            </div>
                                                            <div class="wba-contact-card-expand" :class="{ 'expanded': expanded }">
                                                                <x-filament::icon icon="heroicon-o-chevron-down" style="width: 1rem; height: 1rem;" />
                                                            </div>
                                                        </div>

                                                        {{-- Expandable details --}}
                                                        <div class="wba-contact-card-details" x-show="expanded" x-collapse>
                                                            {{-- Phones --}}
                                                            @if (count($phones) > 0)
                                                                <div class="wba-contact-section">
                                                                    @foreach ($phones as $phone)
                                                                        <div class="wba-contact-item">
                                                                            <x-filament::icon icon="heroicon-o-phone" class="wba-contact-item-icon" />
                                                                            <div class="wba-contact-item-content">
                                                                                <span class="wba-contact-item-value" dir="ltr">{{ $phone['phone'] ?? $phone['wa_id'] ?? '' }}</span>
                                                                                @if (!empty($phone['type']))
                                                                                    <span class="wba-contact-item-type">{{ $phone['type'] }}</span>
                                                                                @endif
                                                                                @if (!empty($phone['wa_id']))
                                                                                    <span class="wba-contact-item-badge">WhatsApp</span>
                                                                                @endif
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @endif

                                                            {{-- Emails --}}
                                                            @if (count($emails) > 0)
                                                                <div class="wba-contact-section">
                                                                    @foreach ($emails as $email)
                                                                        <div class="wba-contact-item">
                                                                            <x-filament::icon icon="heroicon-o-envelope" class="wba-contact-item-icon" />
                                                                            <div class="wba-contact-item-content">
                                                                                <span class="wba-contact-item-value">{{ $email['email'] ?? '' }}</span>
                                                                                @if (!empty($email['type']))
                                                                                    <span class="wba-contact-item-type">{{ $email['type'] }}</span>
                                                                                @endif
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @endif

                                                            {{-- Organization --}}
                                                            @if ($company || $department || $title)
                                                                <div class="wba-contact-section">
                                                                    <div class="wba-contact-item">
                                                                        <x-filament::icon icon="heroicon-o-building-office" class="wba-contact-item-icon" />
                                                                        <div class="wba-contact-item-content">
                                                                            @if ($company)
                                                                                <span class="wba-contact-item-value">{{ $company }}</span>
                                                                            @endif
                                                                            @if ($department)
                                                                                <span class="wba-contact-item-type">{{ $department }}</span>
                                                                            @endif
                                                                            @if ($title)
                                                                                <span class="wba-contact-item-type">{{ $title }}</span>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif

                                                            {{-- Addresses --}}
                                                            @if (count($addresses) > 0)
                                                                <div class="wba-contact-section">
                                                                    @foreach ($addresses as $address)
                                                                        @php
                                                                            $addressParts = array_filter([
                                                                                $address['street'] ?? null,
                                                                                $address['city'] ?? null,
                                                                                $address['state'] ?? null,
                                                                                $address['zip'] ?? null,
                                                                                $address['country'] ?? null,
                                                                            ]);
                                                                        @endphp
                                                                        @if (count($addressParts) > 0)
                                                                            <div class="wba-contact-item">
                                                                                <x-filament::icon icon="heroicon-o-map-pin" class="wba-contact-item-icon" />
                                                                                <div class="wba-contact-item-content">
                                                                                    <span class="wba-contact-item-value">{{ implode(', ', $addressParts) }}</span>
                                                                                    @if (!empty($address['type']))
                                                                                        <span class="wba-contact-item-type">{{ $address['type'] }}</span>
                                                                                    @endif
                                                                                </div>
                                                                            </div>
                                                                        @endif
                                                                    @endforeach
                                                                </div>
                                                            @endif

                                                            {{-- URLs --}}
                                                            @if (count($urls) > 0)
                                                                <div class="wba-contact-section">
                                                                    @foreach ($urls as $url)
                                                                        <div class="wba-contact-item">
                                                                            <x-filament::icon icon="heroicon-o-globe-alt" class="wba-contact-item-icon" />
                                                                            <div class="wba-contact-item-content">
                                                                                <a href="{{ $url['url'] ?? '#' }}" target="_blank" class="wba-contact-item-link">{{ $url['url'] ?? '' }}</a>
                                                                                @if (!empty($url['type']))
                                                                                    <span class="wba-contact-item-type">{{ $url['type'] }}</span>
                                                                                @endif
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @endif

                                                            {{-- Birthday --}}
                                                            @if ($birthday)
                                                                <div class="wba-contact-section">
                                                                    <div class="wba-contact-item">
                                                                        <x-filament::icon icon="heroicon-o-cake" class="wba-contact-item-icon" />
                                                                        <div class="wba-contact-item-content">
                                                                            <span class="wba-contact-item-value">{{ $birthday }}</span>
                                                                            <span class="wba-contact-item-type">{{ __('wba-filament::chat_center.birthday') }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @empty
                                                    {{-- Fallback if no contacts array --}}
                                                    <div class="wba-contact-card-full">
                                                        <div class="wba-contact-card-header">
                                                            <div class="wba-contact-card-avatar">
                                                                <x-filament::icon icon="heroicon-o-user" style="width: 1.25rem; height: 1.25rem;" />
                                                            </div>
                                                            <div class="wba-contact-card-main">
                                                                <div class="wba-contact-card-label">{{ __('wba-filament::chat_center.contact') }}</div>
                                                                <div class="wba-contact-card-name">{{ $message['body'] }}</div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforelse
                                            @elseif ($message['type'] === 'unsupported')
                                                {{-- Unsupported message type --}}
                                                <div class="wba-unsupported-message">
                                                    <x-filament::icon icon="heroicon-o-question-mark-circle" style="width: 1rem; height: 1rem; opacity: 0.6;" />
                                                    <span>{{ __('wba-filament::chat_center.unsupported_message') }}</span>
                                                </div>
                                            @else
                                                {{-- Text message or media without ID --}}
                                                @if ($message['type'] !== 'text')
                                                    <span class="wba-type-badge">{{ $message['type'] }}</span>
                                                @endif
                                                <div style="white-space: pre-wrap;">{!! $this->formatMessageBody($message['body']) !!}</div>
                                            @endif

                                            {{-- Reactions display - WhatsApp style single badge --}}
                                            @if ($hasReactions)
                                                @php
                                                    $allEmojis = array_keys($groupedReactions);
                                                    $totalCount = array_sum(array_column($groupedReactions, 'count'));
                                                    $allNames = array_unique(array_merge(...array_column($groupedReactions, 'names')));
                                                @endphp
                                                <div class="wba-reactions-display">
                                                    <span class="wba-reaction-badge" title="{{ implode(', ', $allNames) }}">
                                                        <span class="wba-reaction-emojis">{{ implode(' ', $allEmojis) }}</span>@if ($totalCount > 1)<span class="wba-reaction-count">{{ $totalCount }}</span>@endif
                                                    </span>
                                                </div>
                                            @endif

                                            <div class="wba-message-time">
                                                <span>{{ $message['timestamp'] }}</span>
                                                @if ($outgoing && $message['status'])
                                                    <span class="wba-message-status">
                                                        @switch($message['status'])
                                                            @case('sent') ✓ @break
                                                            @case('delivered') ✓✓ @break
                                                            @case('read') <span class="wba-message-status-read">✓✓</span> @break
                                                            @case('failed') <span class="wba-message-status-failed">✗</span> @break
                                                        @endswitch
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        {{-- Reaction button (only for incoming messages - WhatsApp API limitation) --}}
                                        @if (!empty($message['waba_message_id']) && !$message['fromMe'] && $this->canSendMessages())
                                            <div class="wba-reaction-container" x-data="{ open: false }">
                                                <button
                                                    type="button"
                                                    class="wba-reaction-btn"
                                                    x-on:click="open = !open"
                                                    title="{{ __('wba-filament::chat_center.add_reaction') }}"
                                                >
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 1rem; height: 1rem;">
                                                        <circle cx="12" cy="12" r="10"/>
                                                        <path d="M8 14s1.5 2 4 2 4-2 4-2"/>
                                                        <line x1="9" y1="9" x2="9.01" y2="9"/>
                                                        <line x1="15" y1="9" x2="15.01" y2="9"/>
                                                    </svg>
                                                </button>
                                                <div class="wba-emoji-picker" x-show="open" x-on:click.away="open = false" x-cloak>
                                                    @foreach ($availableEmojis as $emoji)
                                                        <button
                                                            type="button"
                                                            class="wba-emoji-btn {{ $myReactionEmoji === $emoji ? 'wba-emoji-btn-selected' : '' }}"
                                                            wire:click="sendReaction({{ $message['id'] }}, '{{ $emoji }}')"
                                                            x-on:click="open = false"
                                                        >
                                                            {{ $emoji }}
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Message input (only show if user can send messages) --}}
                    @if ($this->canSendMessages())
                        @php
                            $serviceWindowOpen = $selectedChat['serviceWindowOpen'] ?? false;
                        @endphp
                        @if (!$serviceWindowOpen)
                            <div class="wba-service-window-warning">
                                <x-filament::icon icon="heroicon-s-exclamation-triangle" class="wba-service-window-warning-icon" />
                                <span>{{ __('wba-filament::chat_center.service_window_closed_hint') }}</span>
                            </div>
                        @endif
                        <form
                            wire:submit.prevent="sendMessage"
                            class="wba-message-input-area wba-flex wba-flex-col wba-gap-2"
                            x-data="{
                                textarea: null,
                                applyFormat(prefix, suffix = null) {
                                    if (!this.textarea) return;
                                    suffix = suffix || prefix;
                                    const start = this.textarea.selectionStart;
                                    const end = this.textarea.selectionEnd;
                                    const text = this.textarea.value;
                                    const selectedText = text.substring(start, end);

                                    if (selectedText) {
                                        const newText = text.substring(0, start) + prefix + selectedText + suffix + text.substring(end);
                                        $wire.messageText = newText;
                                        this.$nextTick(() => {
                                            this.textarea.focus();
                                            this.textarea.setSelectionRange(start + prefix.length, end + prefix.length);
                                        });
                                    } else {
                                        const newText = text.substring(0, start) + prefix + suffix + text.substring(end);
                                        $wire.messageText = newText;
                                        this.$nextTick(() => {
                                            this.textarea.focus();
                                            this.textarea.setSelectionRange(start + prefix.length, start + prefix.length);
                                        });
                                    }
                                }
                            }"
                        >
                            {{-- WhatsApp Formatting Toolbox --}}
                            <div class="wba-formatting-toolbar wba-flex wba-items-center wba-px-1" style="width: 100%; gap: 1rem;">
                                <button
                                    type="button"
                                    @click="applyFormat('*')"
                                    class="wba-format-btn"
                                    title="{{ __('wba-filament::chat_center.format_bold') }}"
                                    @disabled(!$serviceWindowOpen)
                                >
                                    <svg style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                        <path d="M6 4h8a4 4 0 0 1 0 8H6zM6 12h9a4 4 0 0 1 0 8H6z"/>
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    @click="applyFormat('_')"
                                    class="wba-format-btn"
                                    title="{{ __('wba-filament::chat_center.format_italic') }}"
                                    @disabled(!$serviceWindowOpen)
                                >
                                    <svg style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="19" y1="4" x2="10" y2="4"/>
                                        <line x1="14" y1="20" x2="5" y2="20"/>
                                        <line x1="15" y1="4" x2="9" y2="20"/>
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    @click="applyFormat('~')"
                                    class="wba-format-btn"
                                    title="{{ __('wba-filament::chat_center.format_strikethrough') }}"
                                    @disabled(!$serviceWindowOpen)
                                >
                                    <svg style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="4" y1="12" x2="20" y2="12"/>
                                        <path d="M17.5 7.5c0-2-1.5-3.5-3.5-3.5H9c-2 0-3.5 1.5-3.5 3.5s1.5 3.5 3.5 3.5h6"/>
                                        <path d="M6.5 16.5c0 2 1.5 3.5 3.5 3.5h5c2 0 3.5-1.5 3.5-3.5s-1.5-3.5-3.5-3.5H9"/>
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    @click="applyFormat('```')"
                                    class="wba-format-btn"
                                    title="{{ __('wba-filament::chat_center.format_monospace') }}"
                                    @disabled(!$serviceWindowOpen)
                                >
                                    <svg style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="16 18 22 12 16 6"/>
                                        <polyline points="8 6 2 12 8 18"/>
                                    </svg>
                                </button>

                                {{-- Separator --}}
                                <div class="wba-toolbar-separator"></div>

                                {{-- CTA URL Button --}}
                                <button
                                    type="button"
                                    wire:click="openCtaUrlModal"
                                    class="wba-format-btn wba-cta-btn"
                                    title="{{ __('wba-filament::chat_center.cta_url.title') }}"
                                    @disabled(!$serviceWindowOpen)
                                >
                                    <svg style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="8" width="18" height="8" rx="2"/>
                                        <line x1="12" y1="8" x2="12" y2="16"/>
                                        <path d="M9 12h6"/>
                                    </svg>
                                </button>

                                {{-- List Message Button --}}
                                <button
                                    type="button"
                                    wire:click="openListModal"
                                    class="wba-format-btn wba-list-btn"
                                    title="{{ __('wba-filament::chat_center.list.title') }}"
                                    @disabled(!$serviceWindowOpen)
                                >
                                    <svg style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="8" y1="6" x2="21" y2="6"/>
                                        <line x1="8" y1="12" x2="21" y2="12"/>
                                        <line x1="8" y1="18" x2="21" y2="18"/>
                                        <line x1="3" y1="6" x2="3.01" y2="6"/>
                                        <line x1="3" y1="12" x2="3.01" y2="12"/>
                                        <line x1="3" y1="18" x2="3.01" y2="18"/>
                                    </svg>
                                </button>

                                {{-- Carousel Message Button --}}
                                <button
                                    type="button"
                                    wire:click="openCarouselModal"
                                    class="wba-format-btn wba-carousel-btn"
                                    title="{{ __('wba-filament::chat_center.carousel.title') }}"
                                    @disabled(!$serviceWindowOpen)
                                >
                                    <svg style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="2" y="6" width="6" height="12" rx="1"/>
                                        <rect x="9" y="4" width="6" height="16" rx="1"/>
                                        <rect x="16" y="6" width="6" height="12" rx="1"/>
                                    </svg>
                                </button>

                                {{-- Separator --}}
                                <div class="wba-toolbar-separator"></div>

                                {{-- Quick Replies Button --}}
                                <button
                                    type="button"
                                    wire:click="openQuickRepliesModal"
                                    class="wba-format-btn wba-quick-replies-btn"
                                    title="{{ __('wba-filament::quick_replies.chat_center.title') }}"
                                    @disabled(!$serviceWindowOpen)
                                >
                                    <svg style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                    </svg>
                                </button>
                            </div>

                            {{-- Input Area --}}
                            <div class="wba-flex wba-items-end wba-gap-3" style="width: 100%">
                                <div
                                    class="wba-flex-1 wba-min-w-0"
                                    wire:ignore
                                    x-data="{
                                        charCount: 0,
                                        maxChars: 4096,
                                        showSlash: false,
                                        slashSearch: '',
                                        slashIndex: 0,
                                        slashPosition: -1,
                                        quickReplies: @js($quickReplies),
                                        get filteredReplies() {
                                            if (!this.slashSearch) return this.quickReplies;
                                            const search = this.slashSearch.toLowerCase();
                                            return this.quickReplies.filter(r =>
                                                r.title.toLowerCase().includes(search) ||
                                                r.content.toLowerCase().includes(search)
                                            );
                                        },
                                        openSlash(position) {
                                            this.showSlash = true;
                                            this.slashSearch = '';
                                            this.slashIndex = 0;
                                            this.slashPosition = position;
                                        },
                                        closeSlash() {
                                            this.showSlash = false;
                                            this.slashSearch = '';
                                            this.slashIndex = 0;
                                            this.slashPosition = -1;
                                        },
                                        selectReply(reply) {
                                            // Replace from slash position to current cursor with reply content
                                            const textarea = this.$refs.textarea;
                                            const text = textarea.value;
                                            const before = text.substring(0, this.slashPosition);
                                            const after = text.substring(textarea.selectionStart);
                                            $wire.messageText = before + reply.content + after;
                                            this.closeSlash();
                                            this.$nextTick(() => {
                                                textarea.focus();
                                                const newPosition = before.length + reply.content.length;
                                                textarea.setSelectionRange(newPosition, newPosition);
                                                textarea.style.height = 'auto';
                                                textarea.style.height = Math.min(textarea.scrollHeight, 150) + 'px';
                                            });
                                        },
                                        handleInput(e) {
                                            const textarea = this.$refs.textarea;
                                            const text = textarea.value;
                                            const cursorPos = textarea.selectionStart;

                                            if (this.showSlash) {
                                                // Update search text based on what's typed after /
                                                if (cursorPos > this.slashPosition) {
                                                    this.slashSearch = text.substring(this.slashPosition + 1, cursorPos);
                                                    this.slashIndex = 0;
                                                }
                                                // If cursor moved before slash or slash was deleted, close
                                                if (cursorPos <= this.slashPosition || text[this.slashPosition] !== '/') {
                                                    this.closeSlash();
                                                }
                                                // If space is typed, close the dropdown
                                                if (this.slashSearch.includes(' ')) {
                                                    this.closeSlash();
                                                }
                                            } else {
                                                // Check if / was typed at start or after space
                                                const charBefore = cursorPos > 1 ? text[cursorPos - 2] : '';
                                                const charTyped = text[cursorPos - 1];
                                                if (charTyped === '/' && (cursorPos === 1 || charBefore === ' ' || charBefore === '\n')) {
                                                    this.openSlash(cursorPos - 1);
                                                }
                                            }
                                        },
                                        handleKeydown(e) {
                                            if (!this.showSlash) return;

                                            // Handle navigation when dropdown is open
                                            if (e.key === 'ArrowDown') {
                                                e.preventDefault();
                                                this.slashIndex = Math.min(this.slashIndex + 1, this.filteredReplies.length - 1);
                                                this.scrollToActive();
                                            } else if (e.key === 'ArrowUp') {
                                                e.preventDefault();
                                                this.slashIndex = Math.max(this.slashIndex - 1, 0);
                                                this.scrollToActive();
                                            } else if (e.key === 'Enter') {
                                                e.preventDefault();
                                                e.stopImmediatePropagation();
                                                if (this.filteredReplies[this.slashIndex]) {
                                                    this.selectReply(this.filteredReplies[this.slashIndex]);
                                                }
                                            } else if (e.key === 'Escape') {
                                                e.preventDefault();
                                                this.closeSlash();
                                            }
                                        },
                                        scrollToActive() {
                                            this.$nextTick(() => {
                                                const activeEl = this.$refs.slashList?.querySelector('.wba-slash-active');
                                                if (activeEl) {
                                                    activeEl.scrollIntoView({ block: 'nearest' });
                                                }
                                            });
                                        }
                                    }"
                                    style="position: relative;"
                                >
                                    {{-- Slash Command Dropdown --}}
                                    <div
                                        x-show="showSlash"
                                        x-transition:enter="transition ease-out duration-150"
                                        x-transition:enter-start="opacity-0 transform -translate-y-2"
                                        x-transition:enter-end="opacity-100 transform translate-y-0"
                                        x-transition:leave="transition ease-in duration-100"
                                        x-transition:leave-start="opacity-100"
                                        x-transition:leave-end="opacity-0"
                                        class="wba-slash-dropdown"
                                        @click.outside="closeSlash()"
                                    >
                                        <div class="wba-slash-dropdown-header">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                            </svg>
                                            <span>{{ __('wba-filament::quick_replies.chat_center.title') }}</span>
                                            <span x-show="slashSearch" x-text="'/ ' + slashSearch" style="margin-inline-start: auto; opacity: 0.7;"></span>
                                        </div>
                                        <div class="wba-slash-dropdown-list" x-ref="slashList">
                                            <template x-if="filteredReplies.length > 0">
                                                <template x-for="(reply, index) in filteredReplies" :key="reply.id">
                                                    <div
                                                        class="wba-slash-dropdown-item"
                                                        :class="{ 'wba-slash-active': index === slashIndex }"
                                                        @click="selectReply(reply)"
                                                        @mouseenter="slashIndex = index"
                                                    >
                                                        <div class="wba-slash-dropdown-item-title">
                                                            <span x-text="reply.title"></span>
                                                            <template x-if="reply.is_shared && !reply.is_mine">
                                                                <span class="wba-slash-badge wba-slash-badge-shared">{{ __('wba-filament::quick_replies.chat_center.shared_badge') }}</span>
                                                            </template>
                                                            <template x-if="reply.is_mine">
                                                                <span class="wba-slash-badge wba-slash-badge-mine">{{ __('wba-filament::quick_replies.chat_center.my_badge') }}</span>
                                                            </template>
                                                        </div>
                                                        <div class="wba-slash-dropdown-item-content" x-text="reply.content"></div>
                                                    </div>
                                                </template>
                                            </template>
                                            <template x-if="filteredReplies.length === 0">
                                                <div class="wba-slash-empty">
                                                    {{ __('wba-filament::quick_replies.chat_center.no_results') }}
                                                </div>
                                            </template>
                                        </div>
                                        <div class="wba-slash-hint">
                                            <span><kbd>↑↓</kbd> {{ __('wba-filament::quick_replies.chat_center.navigate') }}</span>
                                            <span><kbd>↵</kbd> {{ __('wba-filament::quick_replies.chat_center.select') }}</span>
                                            <span><kbd>Esc</kbd> {{ __('wba-filament::quick_replies.chat_center.close') }}</span>
                                        </div>
                                    </div>

                                    <div class="fi-input-wrp flex w-full rounded-lg shadow-sm ring-1 ring-gray-950/10 transition duration-75 bg-white dark:bg-white/5 dark:ring-white/20 focus-within:ring-2 focus-within:ring-primary-600 dark:focus-within:ring-primary-500">
                                        <textarea
                                            x-ref="textarea"
                                            x-init="charCount = $el.value?.length || 0"
                                            x-effect="
                                                $el.style.height = 'auto';
                                                $el.style.height = Math.min($el.scrollHeight, 150) + 'px';
                                            "
                                            x-model="$wire.messageText"
                                            x-on:input="charCount = $el.value?.length || 0; handleInput($event)"
                                            x-on:keydown="handleKeydown($event)"
                                            rows="1"
                                            class="fi-input block w-full border-none bg-transparent px-3 py-1.5 text-base text-gray-950 outline-none transition duration-75 placeholder:text-gray-400 focus:ring-0 disabled:text-gray-500 sm:text-sm sm:leading-6 dark:text-white dark:placeholder:text-gray-500"
                                            style="resize: none; overflow-y: auto; max-height: 150px; min-height: 38px; width: 100%;"
                                            placeholder="{{ $serviceWindowOpen ? __('wba-filament::chat_center.type_message') : __('wba-filament::chat_center.template_required') }}"
                                            maxlength="4096"
                                            @disabled(!$serviceWindowOpen)
                                            @keydown.enter="if (!showSlash && !$event.shiftKey) { $event.preventDefault(); $wire.sendMessage(); $el.style.height = '38px'; }"
                                        ></textarea>
                                    </div>
                                    {{-- Character counter - shows when approaching limit --}}
                                    <div
                                        x-show="charCount > 3500"
                                        x-transition
                                        class="wba-char-counter"
                                        :class="{ 'wba-char-warning': charCount > 3800, 'wba-char-danger': charCount > 4000 }"
                                    >
                                        <span x-text="charCount"></span> / <span x-text="maxChars"></span>
                                    </div>
                                </div>
                                <div class="wba-shrink-0">
                                    <x-filament::button
                                        type="submit"
                                        icon="heroicon-m-paper-airplane"
                                        icon-position="after"
                                        wire:target="sendMessage"
                                        wire:loading.attr="disabled"
                                        x-bind:disabled="!$wire.messageText?.trim() || $wire.isSendingMessage || !{{ $serviceWindowOpen ? 'true' : 'false' }}"
                                    >
                                        <span wire:loading.delay wire:target="sendMessage">{{ __('wba-filament::chat_center.sending') }}</span>
                                        <span wire:loading.remove wire:target="sendMessage">{{ __('wba-filament::wba.actions.send') }}</span>
                                    </x-filament::button>
                                </div>
                            </div>
                        </form>
                    @endif
                @else
                    {{-- Empty state --}}
                    <div class="wba-chat-empty wba-flex-1">
                        <div class="wba-chat-empty-icon">
                            <x-filament::icon icon="heroicon-o-chat-bubble-bottom-center-text" style="width: 2rem; height: 2rem;" />
                        </div>
                        <p class="wba-chat-empty-title">{{ __('wba-filament::chat_center.select_conversation') }}</p>
                        <p class="wba-chat-empty-text">{{ __('wba-filament::chat_center.select_conversation_hint') }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Lightbox Modal --}}
    @if ($showLightbox)
        <div
            class="wba-lightbox"
            wire:click.self="closeLightbox"
            x-data="{ loaded: false }"
            x-init="if (!@js($lightboxMediaUrl)) { $wire.loadLightboxMedia() }"
            x-on:keydown.escape.window="$wire.closeLightbox()"
        >
            <div class="wba-lightbox-content">
                <button type="button" class="wba-lightbox-close" wire:click="closeLightbox" title="{{ __('wba-filament::wba.actions.close') }}">
                    <x-filament::icon icon="heroicon-o-x-mark" style="width: 1.25rem; height: 1.25rem;" />
                </button>
                @if ($lightboxMediaUrl)
                    <img
                        src="{{ $lightboxMediaUrl }}"
                        alt="{{ __('wba-filament::chat_center.media') }}"
                        x-on:load="loaded = true"
                        x-bind:style="loaded ? '' : 'display: none'"
                    />
                    <div x-show="!loaded" class="wba-lightbox-loading">
                        <x-filament::loading-indicator style="width: 2.5rem; height: 2.5rem; margin: 0 auto 1rem;" />
                        <p>{{ __('wba-filament::chat_center.loading_media') }}</p>
                    </div>
                @else
                    <div class="wba-lightbox-loading">
                        <x-filament::loading-indicator style="width: 2.5rem; height: 2.5rem; margin: 0 auto 1rem;" />
                        <p>{{ __('wba-filament::chat_center.loading_media') }}</p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Document Preview Modal (PDF) --}}
    @if ($showDocumentPreview)
        <div
            class="wba-document-preview"
            wire:click.self="closeDocumentPreview"
            x-on:keydown.escape.window="$wire.closeDocumentPreview()"
        >
            <div class="wba-document-preview-content">
                <div class="wba-document-preview-header">
                    <span class="wba-document-preview-title">{{ $documentPreviewFilename ?? __('wba-filament::chat_center.document') }}</span>
                    <button type="button" class="wba-lightbox-close" wire:click="closeDocumentPreview" title="{{ __('wba-filament::wba.actions.close') }}">
                        <x-filament::icon icon="heroicon-o-x-mark" style="width: 1.25rem; height: 1.25rem;" />
                    </button>
                </div>
                <div class="wba-document-preview-body">
                    @if ($documentPreviewUrl)
                        <iframe src="{{ $documentPreviewUrl }}" title="{{ $documentPreviewFilename }}"></iframe>
                    @else
                        <div class="wba-document-preview-loading">
                            <x-filament::loading-indicator style="width: 2.5rem; height: 2.5rem; margin-bottom: 1rem;" />
                            <p>{{ __('wba-filament::chat_center.loading_document') }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- CTA URL Button Modal --}}
    @if ($showCtaUrlModal)
        <div
            class="wba-modal-overlay"
            wire:click.self="closeCtaUrlModal"
            x-on:keydown.escape.window="$wire.closeCtaUrlModal()"
        >
            <div class="wba-modal-content wba-cta-modal">
                <div class="wba-modal-header">
                    <h3 class="wba-modal-title">{{ __('wba-filament::chat_center.cta_url.title') }}</h3>
                    <button type="button" class="wba-modal-close" wire:click="closeCtaUrlModal">
                        <x-filament::icon icon="heroicon-o-x-mark" style="width: 1.25rem; height: 1.25rem;" />
                    </button>
                </div>
                <div class="wba-modal-body">
                    {{-- Header (optional) --}}
                    <div class="wba-form-group">
                        <label class="wba-form-label">{{ __('wba-filament::chat_center.cta_url.header_text') }}</label>
                        <input
                            type="text"
                            wire:model="ctaHeaderText"
                            class="wba-form-input"
                            placeholder="{{ __('wba-filament::chat_center.cta_url.header_text_placeholder') }}"
                            maxlength="60"
                        >
                        <span class="wba-form-hint">{{ __('wba-filament::chat_center.cta_url.header_text_hint') }}</span>
                    </div>

                    {{-- Body Text (required) --}}
                    <div class="wba-form-group">
                        <label class="wba-form-label wba-required">{{ __('wba-filament::chat_center.cta_url.body_text') }}</label>
                        <textarea
                            wire:model="ctaBodyText"
                            class="wba-form-input wba-form-textarea"
                            placeholder="{{ __('wba-filament::chat_center.cta_url.body_text_placeholder') }}"
                            maxlength="1024"
                            rows="3"
                        ></textarea>
                        <span class="wba-form-hint">{{ __('wba-filament::chat_center.cta_url.body_text_hint') }}</span>
                    </div>

                    {{-- Button Text (required) --}}
                    <div class="wba-form-group">
                        <label class="wba-form-label wba-required">{{ __('wba-filament::chat_center.cta_url.button_text') }}</label>
                        <input
                            type="text"
                            wire:model="ctaButtonText"
                            class="wba-form-input"
                            placeholder="{{ __('wba-filament::chat_center.cta_url.button_text_placeholder') }}"
                            maxlength="20"
                        >
                        <span class="wba-form-hint">{{ __('wba-filament::chat_center.cta_url.button_text_hint') }}</span>
                    </div>

                    {{-- Button URL (required) --}}
                    <div class="wba-form-group">
                        <label class="wba-form-label wba-required">{{ __('wba-filament::chat_center.cta_url.button_url') }}</label>
                        <input
                            type="url"
                            wire:model="ctaButtonUrl"
                            class="wba-form-input"
                            placeholder="{{ __('wba-filament::chat_center.cta_url.button_url_placeholder') }}"
                            dir="ltr"
                        >
                    </div>

                    {{-- Footer (optional) --}}
                    <div class="wba-form-group">
                        <label class="wba-form-label">{{ __('wba-filament::chat_center.cta_url.footer_text') }}</label>
                        <input
                            type="text"
                            wire:model="ctaFooterText"
                            class="wba-form-input"
                            placeholder="{{ __('wba-filament::chat_center.cta_url.footer_text_placeholder') }}"
                            maxlength="60"
                        >
                        <span class="wba-form-hint">{{ __('wba-filament::chat_center.cta_url.footer_text_hint') }}</span>
                    </div>
                </div>
                <div class="wba-modal-footer">
                    <x-filament::button
                        type="button"
                        color="gray"
                        wire:click="closeCtaUrlModal"
                    >
                        {{ __('wba-filament::chat_center.cta_url.cancel') }}
                    </x-filament::button>
                    <x-filament::button
                        type="button"
                        wire:click="sendCtaUrlMessage"
                        wire:loading.attr="disabled"
                        wire:target="sendCtaUrlMessage"
                    >
                        <span wire:loading.remove wire:target="sendCtaUrlMessage">{{ __('wba-filament::chat_center.cta_url.send') }}</span>
                        <span wire:loading wire:target="sendCtaUrlMessage">{{ __('wba-filament::chat_center.sending') }}</span>
                    </x-filament::button>
                </div>
            </div>
        </div>
    @endif

    {{-- List Message Modal --}}
    @if ($showListModal)
        <div
            class="wba-modal-overlay"
            wire:click.self="closeListModal"
            x-on:keydown.escape.window="$wire.closeListModal()"
        >
            <div class="wba-modal-content wba-list-modal">
                <div class="wba-modal-header">
                    <h3 class="wba-modal-title">{{ __('wba-filament::chat_center.list.title') }}</h3>
                    <button type="button" class="wba-modal-close" wire:click="closeListModal">
                        <x-filament::icon icon="heroicon-o-x-mark" style="width: 1.25rem; height: 1.25rem;" />
                    </button>
                </div>
                <div class="wba-modal-body wba-list-modal-body">
                    {{-- Header (optional) --}}
                    <div class="wba-form-group">
                        <label class="wba-form-label">{{ __('wba-filament::chat_center.list.header_text') }}</label>
                        <input
                            type="text"
                            wire:model="listHeaderText"
                            class="wba-form-input"
                            placeholder="{{ __('wba-filament::chat_center.list.header_text_placeholder') }}"
                            maxlength="60"
                        >
                        <span class="wba-form-hint">{{ __('wba-filament::chat_center.list.header_text_hint') }}</span>
                    </div>

                    {{-- Body Text (required) --}}
                    <div class="wba-form-group">
                        <label class="wba-form-label wba-required">{{ __('wba-filament::chat_center.list.body_text') }}</label>
                        <textarea
                            wire:model="listBodyText"
                            class="wba-form-input wba-form-textarea"
                            placeholder="{{ __('wba-filament::chat_center.list.body_text_placeholder') }}"
                            maxlength="4096"
                            rows="3"
                        ></textarea>
                        <span class="wba-form-hint">{{ __('wba-filament::chat_center.list.body_text_hint') }}</span>
                    </div>

                    {{-- Button Text (required) --}}
                    <div class="wba-form-group">
                        <label class="wba-form-label wba-required">{{ __('wba-filament::chat_center.list.button_text') }}</label>
                        <input
                            type="text"
                            wire:model="listButtonText"
                            class="wba-form-input"
                            placeholder="{{ __('wba-filament::chat_center.list.button_text_placeholder') }}"
                            maxlength="20"
                        >
                        <span class="wba-form-hint">{{ __('wba-filament::chat_center.list.button_text_hint') }}</span>
                    </div>

                    {{-- Footer (optional) --}}
                    <div class="wba-form-group">
                        <label class="wba-form-label">{{ __('wba-filament::chat_center.list.footer_text') }}</label>
                        <input
                            type="text"
                            wire:model="listFooterText"
                            class="wba-form-input"
                            placeholder="{{ __('wba-filament::chat_center.list.footer_text_placeholder') }}"
                            maxlength="60"
                        >
                        <span class="wba-form-hint">{{ __('wba-filament::chat_center.list.footer_text_hint') }}</span>
                    </div>

                    {{-- Sections --}}
                    <div class="wba-list-sections">
                        <div class="wba-form-group-header">
                            <label class="wba-form-label wba-required">{{ __('wba-filament::chat_center.list.sections') }}</label>
                            <button
                                type="button"
                                class="wba-btn-add-section"
                                wire:click="addListSection"
                                @disabled(count($listSections) >= 10)
                            >
                                <x-filament::icon icon="heroicon-o-plus" style="width: 0.875rem; height: 0.875rem;" />
                                {{ __('wba-filament::chat_center.list.add_section') }}
                            </button>
                        </div>

                        @foreach ($listSections as $sectionIndex => $section)
                            <div class="wba-list-section" wire:key="section-{{ $sectionIndex }}">
                                <div class="wba-list-section-header">
                                    <span class="wba-list-section-number">{{ __('wba-filament::chat_center.list.section') }} {{ $sectionIndex + 1 }}</span>
                                    @if (count($listSections) > 1)
                                        <button
                                            type="button"
                                            class="wba-btn-remove"
                                            wire:click="removeListSection({{ $sectionIndex }})"
                                            title="{{ __('wba-filament::chat_center.list.remove_section') }}"
                                        >
                                            <x-filament::icon icon="heroicon-o-trash" style="width: 0.875rem; height: 0.875rem;" />
                                        </button>
                                    @endif
                                </div>

                                {{-- Section Title --}}
                                <div class="wba-form-group wba-form-group-compact">
                                    <label class="wba-form-label-sm">{{ __('wba-filament::chat_center.list.section_title') }}</label>
                                    <input
                                        type="text"
                                        wire:model="listSections.{{ $sectionIndex }}.title"
                                        class="wba-form-input wba-form-input-sm"
                                        placeholder="{{ __('wba-filament::chat_center.list.section_title_placeholder') }}"
                                        maxlength="24"
                                    >
                                    <span class="wba-form-hint-sm">{{ __('wba-filament::chat_center.list.section_title_hint') }}</span>
                                </div>

                                {{-- Rows --}}
                                <div class="wba-list-rows">
                                    <div class="wba-list-rows-header">
                                        <label class="wba-form-label-sm">{{ __('wba-filament::chat_center.list.rows') }}</label>
                                        <button
                                            type="button"
                                            class="wba-btn-add-row"
                                            wire:click="addListRow({{ $sectionIndex }})"
                                        >
                                            <x-filament::icon icon="heroicon-o-plus" style="width: 0.75rem; height: 0.75rem;" />
                                            {{ __('wba-filament::chat_center.list.add_row') }}
                                        </button>
                                    </div>

                                    @foreach ($section['rows'] ?? [] as $rowIndex => $row)
                                        <div class="wba-list-row" wire:key="section-{{ $sectionIndex }}-row-{{ $rowIndex }}">
                                            <div class="wba-list-row-header">
                                                <span class="wba-list-row-number">{{ __('wba-filament::chat_center.list.row') }} {{ $rowIndex + 1 }}</span>
                                                @if (count($section['rows'] ?? []) > 1)
                                                    <button
                                                        type="button"
                                                        class="wba-btn-remove-sm"
                                                        wire:click="removeListRow({{ $sectionIndex }}, {{ $rowIndex }})"
                                                        title="{{ __('wba-filament::chat_center.list.remove_row') }}"
                                                    >
                                                        <x-filament::icon icon="heroicon-o-x-mark" style="width: 0.75rem; height: 0.75rem;" />
                                                    </button>
                                                @endif
                                            </div>
                                            <div class="wba-list-row-fields">
                                                <div class="wba-list-row-field">
                                                    <input
                                                        type="text"
                                                        wire:model="listSections.{{ $sectionIndex }}.rows.{{ $rowIndex }}.id"
                                                        class="wba-form-input wba-form-input-xs"
                                                        placeholder="{{ __('wba-filament::chat_center.list.row_id_placeholder') }}"
                                                        maxlength="200"
                                                        dir="ltr"
                                                    >
                                                    <span class="wba-form-hint-xs">{{ __('wba-filament::chat_center.list.row_id') }}</span>
                                                </div>
                                                <div class="wba-list-row-field">
                                                    <input
                                                        type="text"
                                                        wire:model="listSections.{{ $sectionIndex }}.rows.{{ $rowIndex }}.title"
                                                        class="wba-form-input wba-form-input-xs"
                                                        placeholder="{{ __('wba-filament::chat_center.list.row_title_placeholder') }}"
                                                        maxlength="24"
                                                    >
                                                    <span class="wba-form-hint-xs">{{ __('wba-filament::chat_center.list.row_title') }}</span>
                                                </div>
                                                <div class="wba-list-row-field wba-list-row-field-wide">
                                                    <input
                                                        type="text"
                                                        wire:model="listSections.{{ $sectionIndex }}.rows.{{ $rowIndex }}.description"
                                                        class="wba-form-input wba-form-input-xs"
                                                        placeholder="{{ __('wba-filament::chat_center.list.row_description_placeholder') }}"
                                                        maxlength="72"
                                                    >
                                                    <span class="wba-form-hint-xs">{{ __('wba-filament::chat_center.list.row_description') }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="wba-modal-footer">
                    <x-filament::button
                        type="button"
                        color="gray"
                        wire:click="closeListModal"
                    >
                        {{ __('wba-filament::chat_center.list.cancel') }}
                    </x-filament::button>
                    <x-filament::button
                        type="button"
                        wire:click="sendListMessage"
                        wire:loading.attr="disabled"
                        wire:target="sendListMessage"
                    >
                        <span wire:loading.remove wire:target="sendListMessage">{{ __('wba-filament::chat_center.list.send') }}</span>
                        <span wire:loading wire:target="sendListMessage">{{ __('wba-filament::chat_center.sending') }}</span>
                    </x-filament::button>
                </div>
            </div>
        </div>
    @endif

    {{-- Carousel Message Modal --}}
    @if ($showCarouselModal)
        <div
            class="wba-modal-overlay"
            wire:click.self="closeCarouselModal"
            x-on:keydown.escape.window="$wire.closeCarouselModal()"
        >
            <div class="wba-modal-content wba-carousel-modal">
                <div class="wba-modal-header">
                    <h3 class="wba-modal-title">{{ __('wba-filament::chat_center.carousel.title') }}</h3>
                    <button type="button" class="wba-modal-close" wire:click="closeCarouselModal">
                        <x-filament::icon icon="heroicon-o-x-mark" style="width: 1.25rem; height: 1.25rem;" />
                    </button>
                </div>
                <div class="wba-modal-body wba-carousel-modal-body">
                    {{-- Body Text (required) --}}
                    <div class="wba-form-group">
                        <label class="wba-form-label wba-required">{{ __('wba-filament::chat_center.carousel.body_text') }}</label>
                        <textarea
                            wire:model="carouselBodyText"
                            class="wba-form-input wba-form-textarea"
                            placeholder="{{ __('wba-filament::chat_center.carousel.body_text_placeholder') }}"
                            maxlength="1024"
                            rows="2"
                        ></textarea>
                        <span class="wba-form-hint">{{ __('wba-filament::chat_center.carousel.body_text_hint') }}</span>
                    </div>

                    {{-- Media Type Toggle --}}
                    <div class="wba-form-group">
                        <label class="wba-form-label wba-required">{{ __('wba-filament::chat_center.carousel.media_type') }}</label>
                        <div class="wba-media-type-toggle">
                            <button
                                type="button"
                                class="wba-media-type-btn {{ $carouselHeaderType === 'image' ? 'active' : '' }}"
                                wire:click="$set('carouselHeaderType', 'image')"
                            >
                                <svg style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <polyline points="21 15 16 10 5 21"/>
                                </svg>
                                {{ __('wba-filament::chat_center.carousel.media_type_image') }}
                            </button>
                            <button
                                type="button"
                                class="wba-media-type-btn {{ $carouselHeaderType === 'video' ? 'active' : '' }}"
                                wire:click="$set('carouselHeaderType', 'video')"
                            >
                                <svg style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polygon points="23 7 16 12 23 17 23 7"/>
                                    <rect x="1" y="5" width="15" height="14" rx="2" ry="2"/>
                                </svg>
                                {{ __('wba-filament::chat_center.carousel.media_type_video') }}
                            </button>
                        </div>
                        <span class="wba-form-hint">{{ __('wba-filament::chat_center.carousel.media_type_hint') }}</span>
                    </div>

                    {{-- Cards --}}
                    <div class="wba-carousel-cards">
                        <div class="wba-form-group-header">
                            <label class="wba-form-label wba-required">{{ __('wba-filament::chat_center.carousel.cards') }} ({{ count($carouselCards) }}/10)</label>
                            <button
                                type="button"
                                class="wba-btn-add-section"
                                wire:click="addCarouselCard"
                                @disabled(count($carouselCards) >= 10)
                            >
                                <x-filament::icon icon="heroicon-o-plus" style="width: 0.875rem; height: 0.875rem;" />
                                {{ __('wba-filament::chat_center.carousel.add_card') }}
                            </button>
                        </div>

                        @foreach ($carouselCards as $cardIndex => $card)
                            <div class="wba-carousel-card" wire:key="carousel-card-{{ $cardIndex }}">
                                <div class="wba-carousel-card-header">
                                    <span class="wba-carousel-card-number">{{ __('wba-filament::chat_center.carousel.card') }} {{ $cardIndex + 1 }}</span>
                                    @if (count($carouselCards) > 2)
                                        <button
                                            type="button"
                                            class="wba-btn-remove"
                                            wire:click="removeCarouselCard({{ $cardIndex }})"
                                            title="{{ __('wba-filament::chat_center.carousel.remove_card') }}"
                                        >
                                            <x-filament::icon icon="heroicon-o-trash" style="width: 0.875rem; height: 0.875rem;" />
                                        </button>
                                    @endif
                                </div>

                                <div class="wba-carousel-card-fields">
                                    {{-- Media URL --}}
                                    <div class="wba-form-group wba-form-group-compact">
                                        <label class="wba-form-label-sm wba-required">{{ __('wba-filament::chat_center.carousel.media_url') }}</label>
                                        <input
                                            type="url"
                                            wire:model="carouselCards.{{ $cardIndex }}.media_url"
                                            class="wba-form-input wba-form-input-sm"
                                            placeholder="{{ __('wba-filament::chat_center.carousel.media_url_placeholder') }}"
                                            dir="ltr"
                                        >
                                        <span class="wba-form-hint-sm">{{ __('wba-filament::chat_center.carousel.media_url_hint') }}</span>
                                    </div>

                                    {{-- Card Body (optional) --}}
                                    <div class="wba-form-group wba-form-group-compact">
                                        <label class="wba-form-label-sm">{{ __('wba-filament::chat_center.carousel.card_body') }}</label>
                                        <input
                                            type="text"
                                            wire:model="carouselCards.{{ $cardIndex }}.body"
                                            class="wba-form-input wba-form-input-sm"
                                            placeholder="{{ __('wba-filament::chat_center.carousel.card_body_placeholder') }}"
                                            maxlength="160"
                                        >
                                        <span class="wba-form-hint-sm">{{ __('wba-filament::chat_center.carousel.card_body_hint') }}</span>
                                    </div>

                                    {{-- Button Text & URL --}}
                                    <div class="wba-carousel-card-button-fields">
                                        <div class="wba-form-group wba-form-group-compact">
                                            <label class="wba-form-label-sm wba-required">{{ __('wba-filament::chat_center.carousel.button_text') }}</label>
                                            <input
                                                type="text"
                                                wire:model="carouselCards.{{ $cardIndex }}.button_text"
                                                class="wba-form-input wba-form-input-sm"
                                                placeholder="{{ __('wba-filament::chat_center.carousel.button_text_placeholder') }}"
                                                maxlength="20"
                                            >
                                            <span class="wba-form-hint-sm">{{ __('wba-filament::chat_center.carousel.button_text_hint') }}</span>
                                        </div>
                                        <div class="wba-form-group wba-form-group-compact">
                                            <label class="wba-form-label-sm wba-required">{{ __('wba-filament::chat_center.carousel.button_url') }}</label>
                                            <input
                                                type="url"
                                                wire:model="carouselCards.{{ $cardIndex }}.button_url"
                                                class="wba-form-input wba-form-input-sm"
                                                placeholder="{{ __('wba-filament::chat_center.carousel.button_url_placeholder') }}"
                                                dir="ltr"
                                            >
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="wba-modal-footer">
                    <x-filament::button
                        type="button"
                        color="gray"
                        wire:click="closeCarouselModal"
                    >
                        {{ __('wba-filament::chat_center.carousel.cancel') }}
                    </x-filament::button>
                    <x-filament::button
                        type="button"
                        wire:click="sendCarouselMessage"
                        wire:loading.attr="disabled"
                        wire:target="sendCarouselMessage"
                    >
                        <span wire:loading.remove wire:target="sendCarouselMessage">{{ __('wba-filament::chat_center.carousel.send') }}</span>
                        <span wire:loading wire:target="sendCarouselMessage">{{ __('wba-filament::chat_center.sending') }}</span>
                    </x-filament::button>
                </div>
            </div>
        </div>
    @endif

    {{-- Quick Replies Modal --}}
    @if ($showQuickRepliesModal)
        <div
            class="wba-modal-overlay"
            wire:click.self="closeQuickRepliesModal"
            x-on:keydown.escape.window="$wire.closeQuickRepliesModal()"
        >
            <div class="wba-modal-content wba-quick-replies-modal">
                <div class="wba-modal-header">
                    <h3 class="wba-modal-title">{{ __('wba-filament::quick_replies.chat_center.title') }}</h3>
                    <button type="button" class="wba-modal-close" wire:click="closeQuickRepliesModal">
                        <x-filament::icon icon="heroicon-o-x-mark" style="width: 1.25rem; height: 1.25rem;" />
                    </button>
                </div>
                <div class="wba-modal-body">
                    @if (count($quickReplies) > 0)
                        <div class="wba-quick-replies-list">
                            @foreach ($quickReplies as $reply)
                                <div
                                    class="wba-quick-reply-item"
                                    wire:click="selectQuickReply({{ $reply['id'] }})"
                                    wire:key="quick-reply-{{ $reply['id'] }}"
                                >
                                    <div class="wba-quick-reply-title">
                                        <span>{{ $reply['title'] }}</span>
                                        @if ($reply['is_shared'] && !$reply['is_mine'])
                                            <span class="wba-quick-reply-badge wba-quick-reply-badge-shared">
                                                {{ __('wba-filament::quick_replies.chat_center.shared_badge') }}
                                            </span>
                                        @elseif ($reply['is_mine'])
                                            <span class="wba-quick-reply-badge wba-quick-reply-badge-mine">
                                                {{ __('wba-filament::quick_replies.chat_center.my_badge') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="wba-quick-reply-content">{{ $reply['content'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="wba-quick-replies-empty">
                            <x-filament::icon icon="heroicon-o-bolt" class="wba-quick-replies-empty-icon" />
                            <p class="wba-quick-replies-empty-text">{{ __('wba-filament::quick_replies.chat_center.no_replies') }}</p>
                            <p style="font-size: 0.75rem; opacity: 0.7;">{{ __('wba-filament::quick_replies.chat_center.no_replies_hint') }}</p>
                        </div>
                    @endif
                </div>
                <div class="wba-modal-footer">
                    <a
                        href="{{ \Asimnet\WbaFilament\Filament\Resources\WbaQuickReplyResource::getUrl() }}"
                        class="fi-btn fi-btn-size-md fi-btn-color-gray"
                        style="text-decoration: none;"
                        target="_blank"
                    >
                        <x-filament::icon icon="heroicon-o-cog-6-tooth" style="width: 1rem; height: 1rem; margin-inline-end: 0.375rem;" />
                        {{ __('wba-filament::quick_replies.chat_center.manage_replies') }}
                    </a>
                </div>
            </div>
        </div>
    @endif

    @push('scripts')
        <script>
            document.addEventListener('livewire:init', () => {
                let lastMessageCount = 0;
                let userScrolledUp = false;
                const scrollThreshold = 150; // pixels from bottom to consider "at bottom"

                // Track when user scrolls
                const container = document.getElementById('chatMessages');
                if (container) {
                    container.addEventListener('scroll', () => {
                        const distanceFromBottom = container.scrollHeight - container.scrollTop - container.clientHeight;
                        userScrolledUp = distanceFromBottom > scrollThreshold;
                    });
                }

                Livewire.on('chat-messages-loaded', (data) => {
                    const container = document.getElementById('chatMessages');
                    if (!container) return;

                    const messageElements = container.querySelectorAll('.wba-message');
                    const currentCount = messageElements.length;
                    const hasNewMessages = currentCount > lastMessageCount;
                    const isInitialLoad = lastMessageCount === 0;

                    // Calculate distance from bottom
                    const distanceFromBottom = container.scrollHeight - container.scrollTop - container.clientHeight;
                    const isNearBottom = distanceFromBottom <= scrollThreshold;

                    // Auto-scroll only if:
                    // 1. Initial load (first time opening chat)
                    // 2. User is near bottom AND there are new messages
                    // 3. User sent a message (they'll be at bottom)
                    if (isInitialLoad || (isNearBottom && hasNewMessages)) {
                        requestAnimationFrame(() => {
                            container.scrollTop = container.scrollHeight;
                        });
                    }

                    lastMessageCount = currentCount;
                });

                // Reset counter when switching chats
                Livewire.on('chat-selected', () => {
                    lastMessageCount = 0;
                    userScrolledUp = false;
                });

                // Handle older messages loaded - maintain scroll position
                let previousScrollHeight = 0;

                // Before loading older messages, save scroll height
                Livewire.hook('request', ({ component, commit, respond }) => {
                    const container = document.getElementById('chatMessages');
                    if (container) {
                        previousScrollHeight = container.scrollHeight;
                    }
                });

                Livewire.on('older-messages-loaded', () => {
                    const container = document.getElementById('chatMessages');
                    if (!container) return;

                    // After older messages are added, adjust scroll to maintain position
                    requestAnimationFrame(() => {
                        const newScrollHeight = container.scrollHeight;
                        const addedHeight = newScrollHeight - previousScrollHeight;
                        container.scrollTop = container.scrollTop + addedHeight;

                        // Update message count
                        lastMessageCount = container.querySelectorAll('.wba-message').length;
                    });
                });

                // Handle file download
                Livewire.on('download-file', (data) => {
                    const { dataUrl, filename, mimeType } = data[0] || data;
                    if (!dataUrl) return;

                    // Create a temporary link and trigger download
                    const link = document.createElement('a');
                    link.href = dataUrl;
                    link.download = filename || 'download';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                });
            });
        </script>
    @endpush
</x-filament-panels::page>
