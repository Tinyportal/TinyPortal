Upgrading TinyPortal v3.2.0 RC2 for SMF

[size=14pt][color=red][b]Important:[/b][/color][/size]
[list]
[li][size=14pt]Minimum PHP version required to install this version of TinyPortal is PHP version 7.3[/size][/li]
[li]Back up your forum files and database before upgrading. Test the upgrade on a copy of your forum first.[/li]
[li]On MySQL and MariaDB, the installer may convert existing TinyPortal tables to match the forum message text collation. It preserves utf8mb4 support when the forum uses three-byte UTF-8. Allow extra time and disk space for large tables.[/li]
[li]To accept article ratings, enable both Display ratings and Allow to rate in the article options.[/li]
[li]Downloads retain their original line endings. Weekly statistics use the ISO week-numbering year. Existing totals are unchanged.[/li]
[li]RSS and Atom blocks now display descriptions as plain text. Feed links must use HTTP or HTTPS. With SMF caching enabled, updates may take up to 15 minutes to appear.[/li]
[li]When you start an upload from a download category, the form preselects that category if you have access.[/li]
[li]Default TinyPortal menu items use the language of each visitor. In Menu manager, clear "Use the default TinyPortal language string" to edit the standard text. Saved translations apply only when this option is off. The upgrade enables this option for recognised default items without custom translations and preserves renamed items and group restrictions.[/li]
[/list]
