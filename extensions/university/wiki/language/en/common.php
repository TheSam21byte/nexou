<?php
if (!defined('IN_PHPBB')) {
    exit;
}

if (empty($lang) || !is_array($lang)) {
    $lang = [];
}

$lang = array_merge($lang, [
    'UNIVERSITY_WIKI_NAV_LINK' => 'Wiki',
    'UNIVERSITY_WIKI_TITLE' => 'NexoU Collaborative Wiki',
    'UNIVERSITY_WIKI_INTRO' => 'Guides, academic procedures, thesis tips, and open educational resources built by the Peruvian university community.',
    'UNIVERSITY_WIKI_ALL_CATEGORIES' => 'All categories',
    'UNIVERSITY_WIKI_SEARCH_PLACEHOLDER' => 'Search wiki articles...',
    'UNIVERSITY_WIKI_SEARCH_BTN' => 'Search',
    'UNIVERSITY_WIKI_NEW_ARTICLE' => 'New article',
    'UNIVERSITY_WIKI_EMPTY' => 'No wiki articles matched your search.',
    'UNIVERSITY_WIKI_CREATE_TITLE' => 'Create Wiki Article',
    'UNIVERSITY_WIKI_EDIT_TITLE' => 'Edit Wiki Article',
    'UNIVERSITY_WIKI_HISTORY_TITLE' => 'Revision History',
    'UNIVERSITY_WIKI_BACK_INDEX' => 'Back to Wiki',
    'UNIVERSITY_WIKI_BACK_ARTICLE' => 'Back to article',
    'UNIVERSITY_WIKI_EDIT_BTN' => 'Edit article',
    'UNIVERSITY_WIKI_HISTORY_BTN' => 'Revision history',
    'UNIVERSITY_WIKI_FIELD_CATEGORY' => 'Category',
    'UNIVERSITY_WIKI_FIELD_TITLE' => 'Article title',
    'UNIVERSITY_WIKI_FIELD_SUMMARY' => 'Short summary (optional)',
    'UNIVERSITY_WIKI_FIELD_CONTENT' => 'Content',
    'UNIVERSITY_WIKI_FIELD_NOTE' => 'Change note (reason for edit)',
    'UNIVERSITY_WIKI_SAVE_BTN' => 'Save article',
    'UNIVERSITY_WIKI_CANCEL_BTN' => 'Cancel',
    'UNIVERSITY_WIKI_META_REVISION' => 'Revision',
    'UNIVERSITY_WIKI_META_AUTHOR' => 'Author',
    'UNIVERSITY_WIKI_META_EDITOR' => 'Last edited by',
    'UNIVERSITY_WIKI_META_UPDATED' => 'Updated',
    'UNIVERSITY_WIKI_META_NOTE' => 'Change note',
    'UNIVERSITY_WIKI_CURRENT_BADGE' => 'Current',
    'UNIVERSITY_WIKI_VIEW_REV' => 'View revision',
    'UNIVERSITY_WIKI_NOT_FOUND' => 'The requested wiki article or revision was not found.',
    'UNIVERSITY_WIKI_NO_VIEW_PERMISSION' => 'You do not have permission to view the Wiki.',
    'UNIVERSITY_WIKI_NO_CREATE_PERMISSION' => 'Sign in with an authorized account to create Wiki articles.',
    'UNIVERSITY_WIKI_NO_EDIT_PERMISSION' => 'Sign in with an authorized account to edit Wiki articles.',
    'UNIVERSITY_WIKI_ERR_TITLE' => 'Title must be between 4 and 200 characters.',
    'UNIVERSITY_WIKI_ERR_CONTENT' => 'Article content must be at least 20 characters long.',
    'UNIVERSITY_WIKI_ERR_CATEGORY' => 'Please select a valid category.',
]);
