<?php
// =============================================
// Google OAuth2 Configuration
// =============================================
// To enable Google login:
// 1. Go to https://console.cloud.google.com/
// 2. Create a project → APIs & Services → Credentials
// 3. Create OAuth 2.0 Client ID (Web application)
// 4. Add Authorized redirect URI:
//    http://localhost/GREENBITE/public/?page=google-callback
// 5. Replace the values below with your real credentials
// =============================================

// Read from environment variables — set in Render dashboard or local .env
define('GOOGLE_CLIENT_ID',     getenv('GOOGLE_CLIENT_ID')     ?: '');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
define('GOOGLE_REDIRECT_URI',  FULL_BASE_URL . '/?page=google-callback');
