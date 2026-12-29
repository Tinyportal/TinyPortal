<?php

// Version: 3.2.0; TPortal

global $txt, $context, $scripturl;

// Permissions
$txt['permissiongroup_tp'] = 'TinyPortal';
$txt['permissiongroup_simple_tp'] = 'Manage TinyPortal';

$txt['permissionname_tp_settings'] = $txt['group_perms_name_tp_settings'] = 'Manage settings';
$txt['permissionhelp_tp_settings'] = 'Allows users to manage TinyPortal settings. Only forum administrators can change the image directory, configure template evaluation, or choose and edit a custom front page template.';
$txt['cannot_tp_settings'] = 'Sorry, you aren\'t allowed to manage TinyPortal settings.';

$txt['permissionname_tp_blocks'] = $txt['group_perms_name_tp_blocks'] = 'Manage blocks';
$txt['permissionhelp_tp_blocks'] = 'Allows users to manage blocks, including deleting PHP and script blocks. Only forum administrators can create or copy PHP and script blocks or edit their code.';
$txt['cannot_tp_blocks'] = 'Sorry, you aren\'t allowed to manage blocks.';

$txt['permissionname_tp_articles'] = $txt['group_perms_name_tp_articles'] = 'Manage articles';
$txt['permissionhelp_tp_articles'] = 'Allows users to manage articles and categories, schedule publication, and moderate article comments. Article managers can view all article pages and categories, including those restricted to other membergroups. Published articles from these categories can also appear on their front page, in search results, blocks and SSI listings. Only forum administrators can edit PHP article code or external imports, delete PHP articles, or choose and edit custom category templates.';
$txt['cannot_tp_articles'] = 'Sorry, you aren\'t allowed to manage articles.';

$txt['permissionname_tp_submithtml'] = $txt['group_perms_name_tp_submithtml'] = 'Can submit HTML articles';
$txt['permissionhelp_tp_submithtml'] = 'Allows users to write and submit HTML articles.';
$txt['cannot_tp_submithtml'] = 'Sorry, you aren\'t allowed to submit HTML articles.';

$txt['permissionname_tp_submitbbc'] = $txt['group_perms_name_tp_submitbbc'] = 'Can submit BBC articles';
$txt['permissionhelp_tp_submitbbc'] = 'Allows users to write and submit articles using BBCode.';
$txt['cannot_tp_submitbbc'] = 'Sorry, you aren\'t allowed to submit BBC articles.';

$txt['permissionname_tp_editownarticle'] = $txt['group_perms_name_tp_editownarticle'] = 'Can edit own articles';
$txt['permissionhelp_tp_editownarticle'] = 'Allows users to edit their own unlocked articles. PHP article code and external imports can only be edited by forum administrators.';
$txt['cannot_tp_editownarticle'] = 'Sorry, you aren\'t allowed to edit your article.';

$txt['permissionname_tp_alwaysapproved'] = $txt['group_perms_name_tp_alwaysapproved'] = 'Article submissions and edits without approval';
$txt['permissionhelp_tp_alwaysapproved'] = 'Allows submitted articles and subsequent edits to be approved automatically. Users still need permission to submit or edit articles.';
$txt['cannot_tp_alwaysapproved'] = 'Article submission or update needs to be approved first.';

$txt['permissionname_tp_artcomment'] = $txt['group_perms_name_tp_artcomment'] = 'Can comment on articles';
$txt['permissionhelp_tp_artcomment'] = 'Allows signed-in users to comment on published articles they can access when comments are enabled, and to delete their own comments.';
$txt['cannot_tp_artcomment'] = 'Sorry, you aren\'t allowed to add comments.';

$txt['permissionname_tp_can_admin_shout'] = $txt['group_perms_name_tp_can_admin_shout'] = 'Manage TPshout';
$txt['permissionhelp_tp_can_admin_shout'] = 'Allows users to manage shoutbox settings and edit or delete shouts.';
$txt['cannot_tp_can_admin_shout'] = 'Sorry, you aren\'t allowed to manage the shoutbox.';

$txt['permissionname_tp_can_shout'] = $txt['group_perms_name_tp_can_shout'] = 'Can post shouts';
$txt['permissionhelp_tp_can_shout'] = 'Allows users to post in the shoutbox and view its history.';
$txt['cannot_tp_can_shout'] = 'Sorry, you aren\'t allowed to post shouts.';

$txt['permissionname_tp_can_search'] = $txt['group_perms_name_tp_can_search'] = 'Can Search Articles and Downloads.';
$txt['permissionhelp_tp_can_search'] = 'Allows users to use TinyPortal search. Results are limited to articles and downloads they can access.';
$txt['cannot_tp_can_search'] = 'Sorry, you aren\'t allowed to search for Articles and Downloads.';

$txt['permissionname_tp_dlmanager'] = $txt['group_perms_name_tp_dlmanager'] = 'Manage TPdownloads';
$txt['permissionhelp_tp_dlmanager'] = 'Allows users to administer TPdownloads, including managing categories, approving submissions, and accessing downloads in restricted categories.';
$txt['cannot_tp_dlmanager'] = 'Sorry, you aren\'t allowed to manage the TPdownloads.';

$txt['permissionname_tp_dlupload'] = $txt['group_perms_name_tp_dlupload'] = 'Upload file';
$txt['permissionhelp_tp_dlupload'] = 'Allows users to upload files to download categories they can access. Submissions may require approval.';
$txt['cannot_tp_dlupload'] = 'Sorry, you aren\'t allowed to upload files to the file manager.';

$txt['permissionname_tp_dlcreatetopic'] = $txt['group_perms_name_tp_dlcreatetopic'] = 'Create Download topic';
$txt['permissionhelp_tp_dlcreatetopic'] = 'Allows users to create a forum topic linked to a download. They must be able to start topics on an allowed board, and topic creation must be enabled. Only download managers can create a topic during upload when download approval is required.';
$txt['cannot_tp_dlcreatetopic'] = 'Sorry, you aren\'t allowed to create support topics.';

$txt['permissionname_tp_can_list_images'] = $txt['group_perms_name_tp_can_list_images'] = 'Manage TPListImage';
$txt['permissionhelp_tp_can_list_images'] = 'Allows users to view, upload, rename and delete Quick List images, article illustrations, menu icons, download screenshots and download icons. Protected images cannot be renamed or deleted. Changing a referenced image requires confirmation when the action is otherwise allowed.';
$txt['cannot_tp_can_list_images'] = 'Sorry, you aren\'t allowed to manage images in TPListImage.';

// Panels
$txt['bottom-tp-upshrink_description'] = 'Bottom panel';
$txt['center-tp-upshrink_description'] = 'Center panel';
$txt['left-tp-upshrink_description'] = 'Left panel';
$txt['lower-tp-upshrink_description'] = 'Lower panel';
$txt['right-tp-upshrink_description'] = 'Right panel';
$txt['top-tp-upshrink_description'] = 'Top panel';

// Who
$txt['tp-who-article'] = 'Viewing the article &quot;<a href="%3$s?page=%2$s">%1$s</a>&quot;.';
$txt['tp-who-articles'] = 'Viewing articles';
$txt['tp-who-article-search'] = 'Searching articles.';
$txt['tp-who-categories'] = 'Viewing an article category page';
$txt['tp-who-category'] = 'Viewing the category page &quot;<a href="%3$s?cat=%2$s">%1$s</a>&quot;.';
$txt['tp-who-downloads'] = 'Viewing downloads';
$txt['tp-who-download-categories'] = 'Viewing a download category.';
$txt['tp-who-download-category'] = 'Viewing the download category &quot;<a href="%3$s?action=tportal;sa=download;dl=cat%2$s">%1$s</a>&quot;.';
$txt['tp-who-download-items'] = 'Viewing a download.';
$txt['tp-who-download-item'] = 'Viewing the download &quot;<a href="%3$s?action=tportal;sa=download;dl=item%2$s">%1$s</a>&quot;.';
$txt['tp-who-downloading'] = 'Downloading a file.';
$txt['tp-who-downloading-item'] = 'Downloading &quot;<a href="%3$s?action=tportal;sa=download;dl=item%2$s">%1$s</a>&quot;.';
$txt['tp-who-download-search'] = 'Searching downloads.';
$txt['tp-who-download-stats'] = 'Viewing download statistics.';
$txt['tp-who-upload'] = 'Uploading a file.';
$txt['tp-who-edit-download'] = 'Editing a download.';
$txt['tp-who-myarticles'] = 'Viewing their own articles.';
$txt['tp-who-write-html'] = 'Writing an HTML article.';
$txt['tp-who-write-bbc'] = 'Writing a BBC article.';
$txt['tp-who-write-article'] = 'Submitting an article.';
$txt['tp-who-edit-article'] = 'Editing an article.';
$txt['tp-who-article-comments'] = 'Viewing or managing article comments.';
$txt['tp-who-block'] = 'Viewing a TinyPortal block.';
$txt['tp-who-credits'] = 'Viewing TinyPortal credits.';
$txt['tp-who-portal'] = 'Viewing TinyPortal.';
$txt['tp-who-frontpage'] = 'Viewing the TinyPortal front page.';
$txt['tp-who-admin'] = 'Viewing TinyPortal administration.';
$txt['tp-who-admin-settings'] = 'Managing TinyPortal settings.';
$txt['tp-who-admin-articles'] = 'Managing articles.';
$txt['tp-who-admin-categories'] = 'Managing article categories.';
$txt['tp-who-admin-blocks'] = 'Managing blocks and panels.';
$txt['tp-who-admin-menu'] = 'Managing menus.';
$txt['tp-who-admin-images'] = 'Managing TinyPortal images.';
$txt['tp-who-admin-downloads'] = 'Managing downloads.';
$txt['tp-who-admin-shout'] = 'Managing the shoutbox.';
$txt['tp-who-shout'] = 'Viewing the shoutbox.';
$txt['tp-who-profile'] = 'Viewing a TinyPortal member profile.';
$txt['tp-who-forum-index'] = 'Viewing the forum index';
$txt['whoall_forum'] = 'Viewing the board index';

// Articles
$txt['tp-categorynoarticles'] = 'This category doesn\'t have any articles assigned to it.';
$txt['tp-editarticle'] = 'Edit article';
$txt['tp-created'] = 'Created at';
$txt['tp-author'] = 'Author';
$txt['tp-articlenotexist'] = 'This article is unavailable. It may be unpublished or missing, or you may not have permission to view it.';
$txt['tp-delete'] = 'Delete';
$txt['tp-viewarticle'] = 'View article';
$txt['tp-comments'] = 'Comments';
$txt['tp-categorynotexist'] = 'This category does not exist or you do not have permission to view it.';
$txt['tp-ratings'] = 'Ratings';
$txt['tp-ratingaverage'] = 'Rating: ';
$txt['tp-article-already-rated'] = 'You have rated this article.';
$txt['tp-ratingvotes'] = 'Rates: ';
$txt['tp-by'] = 'Written by';
$txt['tp-readmore'] = 'Read More';
$txt['tp-submitarticlebbc'] = 'Write BBC article';
$txt['tp-articlessubmitted'] = 'New article(s): ';
$txt['tp-permanent'] = 'Permanent?';
$txt['tp-views'] = 'Views';
$txt['tp-onereply'] = 'Reply';
$txt['tp-numreplies'] = 'Replies';
$txt['tp-reply'] = 'Reply';
$txt['tp-noname'] = '-no name-';
$txt['tp-comment'] = 'Comment';
$txt['tp-writecomment'] = 'Write comment';
$txt['tp-printgoback'] = 'Go back to article';
$txt['tp-print'] = 'Print';
$txt['tp-confirmcommentdelete'] = 'Are you sure you want to delete this comment?';
$txt['tp-bycom'] = 'Comment by';
$txt['tp-comment-last-edit'] = 'Last edit: %1$s';
$txt['tp-comment-last-edit-by'] = 'Last edit: %1$s by %2$s';
$txt['tp-nolinkcomments'] = '(It is not allowed to post links in comments)';
$txt['tp-cannotcomment'] = 'You don\'t have permission to comment, or comments have been turned off for this article.';
$txt['tp_rate'] = 'Rate it!';

// Blocks
$txt['tp-unread'] = 'Show unread';
$txt['tp-stats'] = 'Stats';
$txt['tp-guest'] = 'Guest';
$txt['block-upshrink_description'] = 'Collapse or expand block';
$txt['edit_description'] = 'Edit block contents';
$txt['tp-pm'] = 'PM: ';
$txt['tp-pm2'] = 'New: ';
$txt['tp-replies'] = 'Show replies';
$txt['tp-showownposts'] = 'Show own posts';
$txt['tp-loggedintime'] = 'Total logged in:';
$txt['tp-submitarticle'] = 'Write HTML article';
$txt['tp-quick_login_dec'] = 'Login with username, password and session length';
$txt['tp-latest'] = 'Latest';
$txt['tp-mostonline-today'] = 'Online today';
$txt['tp-mostonline'] = 'Online ever';
$txt['tp-users'] = 'Users';
$txt['tp-guests'] = 'Guests';
$txt['tp-total'] = 'Total';
$txt['tp-changetheme'] = 'Change';
$txt['tp-nothemeschosen'] = 'No themes are chosen';
// argument(s): forum name, login URL, login JavaScript snippet
$txt['tp-welcome_guest'] = 'Welcome to <strong>%1$s</strong>. Please <a href="%2$s" onclick="%3$s">login</a>.';
// argument(s): forum name, login URL, login JavaScript snippet, signup URL
$txt['tp-welcome_guest_register'] = 'Welcome to <strong>%1$s</strong>. Please <a href="%2$s" onclick="%3$s">login</a> or <a href="%4$s">sign up</a>.';
$txt['tp-noguest_access'] = 'Guests are not allowed to browse the forum.';
$txt['tp-notopics'] = 'No topics found';

// Search
$txt['tp-nosearchentered'] = 'Nothing to search for!';
$txt['tp-searcharticles2'] = 'Search articles';
$txt['tp-search'] = 'Search';
$txt['tp-searcharticleshelp'] = 'Search through all allowed articles.';
$txt['tp-searcharticles'] = 'Extended search';
$txt['tp-searcharticleshelp2'] = '<span class="smalltext"><b>You can use the following operators:</b><br>
<B>+</B>&nbsp;&nbsp;include, the word must be present.<br>
<B>-</B>&nbsp;&nbsp;exclude, the word must not be present.<br>
<B>*</B>&nbsp;&nbsp;wildcard at the end of the word.<br><br>
Example: <i>+Morrissey +album +live  <b>OR</B> +Morrissey +album -live <b>OR</B> morris*</i></span>';
$txt['tp-searchintitle'] = 'Search in titles';
$txt['tp-searchinbody'] = 'Search in article texts';
$txt['tp-searchdownloads'] = 'Search Downloads Manager';

// Profile
$txt['articlesprofile2'] = 'All the articles the member has written. Note that articles currently not active or not approved cannot be viewed from here. These can be accessed from the My articles page in TinyPortal';
$txt['tp-category'] = 'Category';
$txt['tpsummary'] = 'Portal summary';
$txt['tp-prof_allarticles'] = 'Total number of articles written:';
$txt['tp-prof_alldownloads'] = 'Total number of submitted files:';
$txt['tp-prof_waitapproval1'] = 'This member has ';
$txt['tp-prof_waitapproval2'] = 'articles waiting approval.';
$txt['tp-prof_offarticles2'] = 'All articles are marked as active.';
$txt['tp-prof_offarticles'] = 'Articles not currently active:';
$txt['tp-more'] = 'More ';
$txt['tp-wysiwygchoice'] = 'Use WYSIWYG editor';
$txt['downloadsprofile'] = 'Uploaded files';
$txt['downloadsprofile2'] = 'All the files uploaded in File Manager. Files not yet approved are shown in italic style.';
$txt['tp-prof_approvdownloads'] = 'Uploads waiting for approval:';
$txt['shoutboxprofile'] = 'View shouts';
$txt['shoutboxprofile2'] = 'All shouts made by the member.';
$txt['tp-prof_allshouts'] = 'Total number of shouts:';

// File Manager
$txt['tp-downloads'] = 'Downloads';
$txt['tp-dlmanageroff'] = 'The TPdownloads module is not active.';
$txt['tp-dluploaded'] = 'New upload(s)';
$txt['tp-uploadedby'] = 'Uploaded by ';

// Shoutbox
$txt['tp-shoutbox'] = 'TinyPortal shoutbox';
$txt['tp-shoutboxsettings'] = 'Shoutbox settings';
$txt['shout!'] = 'Shout!';
$txt['tp-shout-history'] = 'History';
$txt['tp-shout-refresh'] = 'Refresh';
$txt['tp-shout'] = 'Shout';
$txt['alert_shout_mention'] = 'You have been mentioned by {user_mention} in a shoutbox message';
$txt['alert_tp_comment_mention'] = 'You have been mentioned by {user_mention} in an article comment';

// Color picker
$txt['tp_change_color'] = 'Change color';
$txt['tp_black'] = 'Black';
$txt['tp_red'] = 'Red';
$txt['tp_yellow'] = 'Yellow';
$txt['tp_pink'] = 'Pink';
$txt['tp_green'] = 'Green';
$txt['tp_orange'] = 'Orange';
$txt['tp_purple'] = 'Purple';
$txt['tp_blue'] = 'Blue';
$txt['tp_beige'] = 'Beige';
$txt['tp_brown'] = 'Brown';
$txt['tp_teal'] = 'Teal';
$txt['tp_navy'] = 'Navy';
$txt['tp_maroon'] = 'Maroon';
$txt['tp_limegreen'] = 'Limegreen';

// SCE Editor
$txt['editor_tp_floatleft'] = 'Insert float left div';
$txt['editor_tp_floatright'] = 'Insert float right div';

// Menu texts
$txt['tp-adminheader1'] = 'Settings & frontpage';
$txt['tp-adminpanels'] = 'Panels & blocks';
$txt['tp-menumanager'] = 'Menu manager';
$txt['tp-internalmenu'] = 'SMF Menu';

// Various
$txt['tp-send'] = 'Save';
$txt['tp-tphelp'] = 'TinyPortal';
$txt['tp-none'] = '- none -';
$txt['tp-settings'] = 'Settings';
$txt['tp-frontpage'] = 'Frontpage';
$txt['tp-articles'] = 'Articles';
$txt['tp-blocks'] = 'Blocks';
$txt['tp-menu-article-search'] = 'Article Search';
$txt['tp-menu-download-search'] = 'Download Search';
$txt['tp-menu-upload-file'] = 'Upload a file';
$txt['tp-dl-section-stats'] = 'Download statistics';
$txt['tp-myarticles'] = 'My articles';
$txt['tp-notapproved'] = 'This article hasn\'t been approved yet.';
$txt['tp-noton'] = 'This article isn\'t active.';
$txt['tp-admin'] = 'TP admin';
$txt['tp-article'] = 'Article';
$txt['tp-noarticlesfound'] = 'No articles were found.';
$txt['tp-hide'] = 'Hide';
$txt['tp-blockoverview'] = 'Block access';
$txt['tp-cannotfetchfile'] = 'Text is unavailable.';
$txt['tp-categories'] = 'Categories';
$txt['tp-edit'] = 'Edit';
$txt['tp-delete-failed'] = 'The item could not be deleted. Nothing was changed.';
$txt['tp-expired-start'] = 'This article is not published!';
$txt['tp-expired-start2'] = ' until ';
$txt['tp-forum'] = 'Forum';
$txt['tp_unapproved_members'] = 'Unapproved: ';
$txt['tp_modreports'] = 'Modreports:';
$txt['tp-showcomments'] = 'Show article comments';
$txt['tp-no-sa-url'] = 'No subaction found in url';
$txt['tp-no-sa-list'] = 'This is not a valid subaction';
$txt['tp-noadmin'] = 'Sorry, you are not allowed to access this TinyPortal admin page.';
$txt['tp_maintenace'] = 'Maintenance mode';
$txt['tp-nocategory'] = 'This article isn\'t assigned to a category yet.';
$txt['tp-acronymdays'] = 'd ';
$txt['tp-acronymhours'] = 'h ';
$txt['tp-acronymminutes'] = 'm ';
$txt['tp-panels'] = 'Panels';
$txt['tp-fromcategory'] = 'Posted in ';
$txt['tp-authorinfo'] = 'About the author';
$txt['tp-poster1'] = ' registered at ';
$txt['tp-poster2'] = ' on ';
$txt['tp-poster3'] = ' and has posted ';
$txt['tp-publish'] = 'Promote topic';
$txt['tp-poster4'] = ' posts in the boards since then. Last visit was  ';
$txt['tp-poster5'] = ' is no longer a member with this community.';
$txt['tp-error'] = 'TP error';
$txt['tp-image-upload-type-error'] = 'Choose a JPEG, PNG, or GIF image.';
$txt['tp-image-upload-failed'] = 'The image could not be uploaded.';
$txt['tp-submissions'] = 'Submissions';
$txt['tp-ungroupedmembers'] = 'Ungrouped members';
$txt['tp-unpublish'] = 'Remove promotion';
$txt['tp-quicklist'] = 'My images quick-list';
$txt['tp-quicklist2'] = 'The images below are small thumbnails of the original pictures. By dragging them into the editor the picture is inserted into the editor.';
$txt['tp-uploadfile'] = 'Upload a new image into the quick-list';

$txt['tp-bytes'] = ' bytes';
$txt['tp-kb'] = ' Kb';
$txt['tp-mb'] = ' Mb';
$txt['tp-gb'] = ' Gb';

// TPSearch
$txt['tp-search-no-results'] = 'Sorry, no matches were found';

// TPsubs
$txt['tp-article-icon-upload-failed'] = 'The article icon could not be uploaded.';
$txt['tp-adminmenu'] = 'TinyPortal admin menu';

// Shared labels and messages
$txt['tp-sortby'] = 'Sort by';
$txt['tp-id'] = 'ID';
$txt['tp-actions'] = 'Actions';
$txt['tp-member'] = 'Member';
$txt['tp-no_title'] = '-no title-';
$txt['tp-block'] = 'Block';
$txt['tp-appearance'] = 'Appearance';
$txt['tp-filter'] = 'Filter';
$txt['tp-article-category'] = 'Article category';
$txt['tp-cancel'] = 'Cancel';
$txt['tp-image-too-large'] = 'Choose an image no larger than %d KB.';
$txt['tp-title'] = 'Title';
$txt['tp-uncategorised'] = 'Uncategorized';
$txt['tp-shortname'] = 'Short name';
$txt['tp-yes'] = 'Yes';
$txt['tp-no'] = 'No';
$txt['tp-islocked'] = 'This article is locked for editing';
$txt['tp-upload'] = 'Upload';
$txt['tp-icon'] = 'Icon';
$txt['tp-name'] = 'Name';
$txt['tp-download'] = 'Download';
$txt['tp-confirm'] = 'Are you sure?';
$txt['tp-approve'] = 'Approve';
$txt['tp-maxsize'] = 'File size limit';

// Shared download labels and messages
$txt['tp-dlviews'] = 'Views / downloads';
$txt['tp-dlfeatured'] = 'Featured download';
$txt['tp-none-value'] = 'None';
$txt['tp-dluploadtext'] = 'Description';
$txt['tp-dl-upload-source'] = 'Download source';
$txt['tp-dl-upload-source-file'] = 'Uploaded file';
$txt['tp-dl-upload-source-url'] = 'External URL';
$txt['tp-dl-upload-source-empty'] = 'Empty item';
$txt['tp-dl-upload-source-required'] = 'Choose a download source.';
$txt['tp-dl-upload-invalid-url'] = 'Enter a complete HTTP or HTTPS URL.';
$txt['tp-dl-upload-max-size'] = 'Maximum file size: %s.';
$txt['tp-dl-upload-file-types'] = 'Allowed file types: %s.';
$txt['tp-maxuploadsize'] = 'Max upload size';
$txt['tp-dlcreatetopic'] = 'Create new topic';
$txt['tp-dlfilesize'] = 'Filesize';
$txt['tp-dlmorefiles'] = 'Download additional files:';
$txt['tp-useredit'] = 'Edit file';
$txt['tp-dlpreview'] = 'View download';
$txt['tp-filename'] = 'Filename';
$txt['tp-uploadnewfileexisting'] = 'Upload a new file <br><span class="smalltext"> (the existing file will be replaced.)</span>';
$txt['tp-uploadnewpicexisting'] = 'Existing screenshot/image';
$txt['tp-uploadnewpic'] = 'Upload a new image<br><span class="smalltext">(supported extensions: jpg, gif or png. The existing image will be replaced.)</span>';
$txt['tp-dldelete'] = 'Delete?';
$txt['tp-dlattachloose'] = 'Detach it?';
$txt['tp-dlmorefiles2'] = 'Link to existing download';
$txt['tp-dlapprove'] = 'Approval?';
$txt['tp-childcategories'] = 'Child categories';
$txt['tp-dlfiles'] = 'Files';
$txt['tp-nofiles'] = 'There are no files in this category.';
$txt['tp-dl-stat-downloads'] = 'Most downloaded files';
$txt['tp-dl-stat-views'] = 'Most viewed files';
$txt['tp-dl-stat-category_downloads'] = 'Categories with the most downloads';
$txt['tp-dl-stat-category_views'] = 'Categories with the most views';
$txt['tp-dl-stat-size'] = 'Largest files';
$txt['tp-dl-stat-recent'] = 'Most recent files';
$txt['tp-dl-stat-rating'] = 'Highest rated files';
$txt['tp-secuploadtypenotallowed'] = 'This file type is not permitted for download uploads.';
