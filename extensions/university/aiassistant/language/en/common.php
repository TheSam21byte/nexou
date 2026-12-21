<?php
if (!defined('IN_PHPBB')) {
    exit;
}

if (empty($lang) || !is_array($lang)) {
    $lang = [];
}

$lang = array_merge($lang, [
    'UNIVERSITY_AIASSISTANT_PAGE_TITLE' => 'AI Assistant Status',
    'UNIVERSITY_AIASSISTANT_HEADING' => 'AI Service Integration Status',
    'UNIVERSITY_AIASSISTANT_DESCRIPTION' => 'This diagnostic page verifies internal connectivity between phpBB and the decoupled FastAPI AI service without invoking external models.',
    'UNIVERSITY_AIASSISTANT_STATUS_LABEL' => 'Service status',
    'UNIVERSITY_AIASSISTANT_PROVIDER_LABEL' => 'Configured provider',
    'UNIVERSITY_AIASSISTANT_ONLINE' => 'Available',
    'UNIVERSITY_AIASSISTANT_OFFLINE' => 'Unavailable (forum continues operating normally)',

    'UNIVERSITY_AIASSISTANT_NAV_LINK' => 'AI Assistant',
    'UNIVERSITY_AIASSISTANT_CHAT_TITLE' => 'University AI Assistant',
    'UNIVERSITY_AIASSISTANT_CHAT_INTRO' => 'Ask questions about university life, study strategies, thesis planning, or academic resources.',
    'UNIVERSITY_AIASSISTANT_PRIVACY_NOTICE' => 'Notice: queries are processed by the configured AI service (Gemini or local mock). Do not share passwords, personal IDs, or private messages. AI responses are guidance only and are never published automatically.',
    'UNIVERSITY_AIASSISTANT_PROMPT_LABEL' => 'Your question',
    'UNIVERSITY_AIASSISTANT_PROMPT_PLACEHOLDER' => 'Example: What steps should I follow to structure a thesis proposal?',
    'UNIVERSITY_AIASSISTANT_SUBMIT' => 'Ask AI Assistant',
    'UNIVERSITY_AIASSISTANT_ANSWER_HEADING' => 'Assistant response',
    'UNIVERSITY_AIASSISTANT_LOGIN_REQUIRED' => 'You must sign in with an authorized account to use the AI Assistant.',
    'UNIVERSITY_AIASSISTANT_EMPTY_MESSAGE' => 'Please enter a question before submitting.',
    'UNIVERSITY_AIASSISTANT_RATE_LIMIT' => 'You reached the hourly limit (%d requests/hour). Please try again later.',
    'UNIVERSITY_AIASSISTANT_NO_POSTS' => 'There are no visible posts available to process in this topic.',

    'UNIVERSITY_AIASSISTANT_SUMMARIZE_BTN' => 'Summarize topic (AI)',
    'UNIVERSITY_AIASSISTANT_SUMMARIZE_LOADING' => 'Generating summary...',
    'UNIVERSITY_AIASSISTANT_SUMMARIZE_HEADING' => 'AI Topic Summary',
    'UNIVERSITY_AIASSISTANT_SUMMARIZE_KEY_POINTS' => 'Key points',
    'UNIVERSITY_AIASSISTANT_SUMMARIZE_CACHED' => 'Cached summary',

    'UNIVERSITY_AIASSISTANT_SUGGEST_HEADING' => 'AI Reply Draft Assistant',
    'UNIVERSITY_AIASSISTANT_SUGGEST_NOTICE' => 'Generates an editable draft based on this topic. It is never published automatically.',
    'UNIVERSITY_AIASSISTANT_SUGGEST_GOAL_LABEL' => 'Goal for your reply (optional)',
    'UNIVERSITY_AIASSISTANT_SUGGEST_GOAL_PLACEHOLDER' => 'Example: Share a study tip and ask for official sources',
    'UNIVERSITY_AIASSISTANT_SUGGEST_TONE_LABEL' => 'Tone',
    'UNIVERSITY_AIASSISTANT_TONE_HELPFUL' => 'Helpful & collaborative',
    'UNIVERSITY_AIASSISTANT_TONE_ACADEMIC' => 'Academic & formal',
    'UNIVERSITY_AIASSISTANT_TONE_CONCISE' => 'Concise & direct',
    'UNIVERSITY_AIASSISTANT_SUGGEST_BTN' => 'Suggest draft',
    'UNIVERSITY_AIASSISTANT_SUGGEST_LOADING' => 'Generating draft...',
    'UNIVERSITY_AIASSISTANT_INSERT_BTN' => 'Insert into editor',
]);
