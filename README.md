[TinyPortal](https://www.tinyportal.net/) - Portal Mod for SMF
==================================================
![](https://www.tinyportal.net//Themes/tinyportal-theme/images/logo_light.png)

[![Latest Version](https://img.shields.io/github/release/TinyPortal/TinyPortal.svg)](https://github.com/TinyPortal/TinyPortal/releases)
[![Total Downloads](https://img.shields.io/github/downloads/TinyPortal/TinyPortal/total.svg)](https://github.com/TinyPortal/TinyPortal/releases)
[![GitHub issues](https://img.shields.io/github/issues/TinyPortal/TinyPortal.svg)](https://github.com/TinyPortal/TinyPortal/issues)

## What is TinyPortal?

TinyPortal is a mod for SMF that adds a powerful and mature CMS to your SMF Forum in minutes, with native integration, without having to worry about bridging, database, and appearance. Your SMF and TP will be a homogenous ensemble from installation. It's up to you and your creativity to use TP's features to customize your site and organize its content.

## Features included in TinyPortal:

- **Article System:** The article system gives you a CMS system tightly integrated with your forum. Write articles in php, html or bbcode, and choose what member-groups can access them, who can contribute, and how they are approved.

- **Blocks and Panels:** Blocks is a term for the rectangles of information you can use throughout the portal. For the sake of simplicity the page has been divided into the "panels", which when combined can mimic many common page layouts. Blocks can contain regular html, BBC, php code or special written functions that collect specific types of information. You can show them according to which permissions the visitor has, and even show them just in certain sections. 
TinyPortal comes with a number of standard block types, such as: Recent Posts, Theme switcher, Search, Calendar, Poll, RSS feeds, Menu, User Profile block and News.

- **Menu Manager:** The menu manager lets you add Buttons and sub-menus to the SMF menu, so you can directly link to your articles, but also create menus within a portal block available to specific membergroups. You can create and organize various types of menu items: links to articles, categories, downloads or just a custom link. You can choose to have the links open in the current window or a new window.

- **Downloads Manager**: A built-in module that lets you offer files for your members to browse and download. Its works by having the downloadable files placed in categories, letting you restrict member groups access level per each category.

- **ShoutBox:** An integrated message box in which you can leave messages for others to see and thus maintain a simple "chat" on the site. Combined with permissions you will have much freedom in who can participate as well.

## Questions?
For more detailed information about the features of TinyPortal and how to use them, check out the [TinyPortal documentation](https://www.tinyportal.net/docs). If you cannot find what you are looking for in the documentation, please feel free to ask on the [TinyPortal Support forum](https://www.tinyportal.net)

## Changelog
Please click on the appropriate release to see the [Changelog](https://github.com/Tinyportal/TinyPortal/tags)

## What you need to install TinyPortal
1. In order to install TinyPortal, you need to have a working version of Simple Machines Forum. 
SMF version must be SMF2.1. or SMF3.0. Note that SMF3.0 is under development, we cannot guarantee stable support for 3.0 untill a Final version is released.
2. Zip files are provided for install both on the 
[Simple Machines Site](https://custom.simplemachines.org/index.php?mod=97) and the [TinyPortal Site](https://www.tinyportal.net/index.php?action=tportal;sa=download;dl=cat61) (the archive with old version packages is available in the download section).

Note: It is recommended to uninstall any previous version of TinyPortal before you install TinyPortal. Make a backup of all your SMF and TinyPortal files before you uninstall.

SMF2.0 is supported by TinyPortal only up to TinyPortal version 2.3.1. Support for SMF2.0 has been dropped starting TinyPortal version 3.0.0.

## License Information:
The contents of this file are subject to the Mozilla Public License Version 2.0 (the "License");
you may not use this package except in compliance with the License. You may obtain a copy of the License at
https://www.mozilla.org/en-US/MPL/2.0/

### Protecting uploaded downloads

Serve uploaded files through TinyPortal's download action so SMF can enforce category permissions. The packaged Apache .htaccess files deny direct access in tp-downloads and allow only image assets in tp-downloads/icons. Enable the required overrides for that directory (Options, AuthConfig and FileInfo on Apache 2.4). Apply the deny rule to any legacy or custom download directories still served by the site.

On servers that do not process Apache .htaccess files, preferably store the files outside every public document root and alias. Move the files without renaming them and set the existing download_upload_path TinyPortal setting to the absolute directory with a trailing slash. Keep public icons in the packaged icons directory. Upgrades preserve the configured storage path.

If using the packaged directory on Nginx, add equivalent rules to the site's server configuration. Adjust the URL prefix for a forum installed in a subdirectory. The nested rules let the dedicated icons location serve only the listed formats and keep the generic PHP location from handling anything in the download tree.

```nginx
location ^~ /tp-downloads/ {
    deny all;
    location ~* ^/tp-downloads/icons/[a-z0-9_-]+\.(gif|jpe?g|png)$ {
        allow all;
        try_files $uri =404;
    }
}
```

See the [Apache configuration documentation](https://httpd.apache.org/docs/2.4/sections.html#merging) and [Nginx access documentation](https://nginx.org/en/docs/http/ngx_http_access_module.html).