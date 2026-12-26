# Changelog

## [4.6.2] - 26.12.2026

### Changed

- Updated crypt lib to 4.3.0

## [4.6.1] - 26.12.2026

### Added

- Added "state" for the columns of the DataView: a state as link, which opens a dialog, e.g. with its settings
- Added "position", "primary" and "disabled" for the actions of the DataView to sort them, to show them directly in the row and to show that they could not be used for an entry

## [4.6.0] - 24.12.2026

### Added

- Added DataView for the list of the saved entries with search, sorting, filters and a choice between table and grid. It requires WordPress 7.0 or newer, older versions show the table as before. The settings of the view are saved for each user
- Added filters "<prefix>_directory_listing_dataview_columns" and "<prefix>_directory_listing_dataview_item" to describe the contents of the DataView (switches, buttons, links and hints). Without them, all columns and actions from the existing filters of the table are shown there, too
- Added filters "<prefix>_directory_listing_use_dataview" (to use the classic table) and "<prefix>_directory_listing_dataview_scope" and action "<prefix>_directory_listing_dataview_scripts"
- Added `Init::get_package_path()` and `Init::get_package_url()`

### Changed

- The hourly cleanup of the preview files saves its time in an autoloaded option instead of a transient, so it needs no own database query in each request in the backend

### Fixed

- Fixed missing message after deleting several entries at once
- Fixed wrong date (01.01.1970) for local files, whose modification time could not be read
- Fixed loading of directories for users, who are allowed to manage the saved entries, but do not have the general capability
- Fixed possible copy of the credentials of a saved entry, if it is used in the directory listing with the option to save them

## [4.5.0] - 17.11.2026

### Added

- Added filter "<prefix>_directory_listing_term_allowed" to forbid the use of a saved entry with its credentials in the directory listing (e.g. of another user)
- Added optional context as second parameter of `Crypt::encrypt()` and `Crypt::decrypt()`: a value bound to a context can only be decrypted with the very same context
- Values encrypted without context (e.g. by older versions) stay readable: `Crypt::decrypt()` with a context tries them without it, without reporting an error for the first attempt. Only if this fails too, the errors are reported once, with the requested context in their data - so the error names the affected value
- Added `Crypt::get_save_callback()` and `Crypt::get_read_callback()` to encrypt and decrypt the value of a setting with a context

### Changed

- The fields of new entries in the taxonomy are bound to the context "term_fields" (constant `Taxonomy::FIELDS_CONTEXT`), fields saved before stay readable

### Fixed

- Fixed files with the same name being shown multiple times in the file list after changing the directory (unique row keys)

## [4.4.2] - 24.10.2026

### Changed

- Optimized the table style

## [4.4.1] - 19.10.2026

### Added

- Added "notice" for files in the listing: the text is shown below the file name
- Added "disabled" for files in the listing: instead of the actions a warning icon with the notice as title is shown, so the file can not be used

## [4.4.0] - 18.10.2026

### Added

- Added field type "file" for forms: the chosen file is uploaded via REST API (default: media library of WordPress) on submit and its ID is used as value
- Added "one_of" for fields: from fields with the same value at least one must be filled, more than one results in the error message from "one_of_error"
- Added "archive_requires_field" in the configuration to show the option to save the entry as archive only if the named field is filled
- Added "show" as condition for global actions
- Added method "is_archive_allowed()" in listing objects to prevent the saving of the actual configuration as archive entry

### Fixed

- Fixed endless loading hint on opening a saved archive entry
- Fixed required checkbox fields never counting as filled

## [4.3.0] - 18.10.2026

### Added

- Added PHP Unit tests and JavaScript Unit tests (also as GitHub action)
- Added filter "PREFIX_directory_listing_time_budget" to set the time budget for loading directories per request (default: 3 seconds)
- Added filter "PREFIX_service_local_preview_max_filesize" to skip previews for large images (default: 10 MB)

### Changed

- Load as many directories as possible in a single request instead of one directory per request
- Previews of local images are generated only once and are now named uniquely per file
- Local listing uses the data of the directory list instead of further file system requests
- Cleanup of the preview directory runs at most once per hour instead of on every request in wp-admin
- REST endpoint is passed as route to apiFetch (works with every permalink setting and different home URL)
- Nonce is checked before anything else in the REST endpoint; invalid nonce results in an error message
- The permission of the listing object is checked in the REST endpoint
- Error texts are sanitized with wp_kses_post() before output

### Fixed

- Fixed endless reloading of the directory tree in the backend if the tree contains an even number of directories
- Fixed endless loading hint on an empty or invalid server response
- Fixed endless loading if a directory contains a symlink to itself or one of its parents
- Fixed empty tree if a sub-directory links back to the main directory
- Fixed PHP warnings if a sub-directory could not be read
- Fixed outdated tree after an aborted loading process
- Fixed missing removal of term meta (encrypted credentials) on uninstallation
- Local listing accepts only local directories (no other stream wrappers like ftp:// or phar://)

## [4.2.0] - 03.10.2026

### Added

- Added field to search for files in the directory view

## [4.1.5] - 03.10.2026

### Changed

- Check for encrypted fields before returning a listing entry
- Explicit use the local WP_Filesystem handler during cleanup

## [4.1.4] - 03.10.2026

### Changed

- Updated dependencies

## [4.1.3] - 15.08.2026

### Changed

- Now requires PHP 8.2 or newer
- Removed the secondary class on each directory button for better styling in WordPress >= 7.0
- Renamed the XML file for checks against the WordPress Coding Standards
- Remove the inner content of the main element

## [4.1.2] - 27.06.2026

- Updated crypt library

## [4.1.1] - 03.05.2026

### Changed

- Do not use top.document.xy for the listing for better compatibility with the new WordPress desktop mode,
  which runs in an iframe

## [4.1.0] - 26.04.2026

### Added

- Added GitHub action to check for requirements before any release

### Changed

- Now using "Crypt for WordPress" for any encryption of texts
- Now compatible with PHPStan and WordPress Coding Standards

### Removed

- Removed editing of terms in detail page

## [4.0.13] - 08.03.2026

### Fixed

- Fixed missing translations of title and label for local service

## [4.0.12] - 02.03.2026

### Changed

- Do not break output of table type column if listing object is unknown

## [4.0.11] - 01.03.2026

## Fixed

- Fixed spelling of "OpenSsl" class name

## [4.0.10] - 01.03.2026

### Changed

- Updated crypt methods

## [4.0.9] - 23.02.2026

### Changed

- Now also checkboxes are supported in the form

## [4.0.8] - 02.02.2026

### Changed

- Use multiple capabilities

## [4.0.7] - 01.02.2026

### Changed

- Optimized the capabilities for our own terms

## [4.0.6] - 16.01.2026

### Added

- Added permission function for each listing to return the required capability

## [4.0.5] - 26.12.2025

### Fixed

- Do not use unused actions

## [4.0.4] - 07.12.2025

### Changed

- Removed now unused code

## [4.0.3] - 30.11.2025

### Removed

- Removed export marker

## [4.0.2] - 25.11.2025

### Changed

- Optimizations for PHPStan

## [4.0.1] - 25.11.2025

### Fixed

- Fixed wrong error embedding
- Fixed field loading for terms

## [4.0.0] - 25.11.2025

### Added

- Reengined the form handling to dynamic fields

## [3.6.1] - 31.08.2025

### Changed

- Save listing path in term meta
- Added used API key to listing object

## [3.6.0] - 30.08.2025

### Added

- Added export flag for each listing object

## [3.5.0] - 29.08.2025

### Added

- Cleanup the directory to thumbnails from directory listings (max age 1 day)

## [3.4.2] - 27.08.2025

### Changed

- Extended REST hook

## [3.4.1] - 26.08.2025

### Changed

- Check if constants are already defined

## [3.4.0] - 24.08.2025

### Added

- Added cancel button

### Changed

- Do not lowercase the requested directory in REST API
- Rename *_service_*_directory_loading hook to *_directory_listing_*_directory_loading

## [3.3.4] - 16.08.2025

### Added

- Added new hook before the tree is build

### Changed

- Delete transient of listing if any error occurred

### Fixed

- Fixed some typos

## [3.3.3] - 15.08.2025

### Added

- Added new hook to force further loading of directory or break it

### Fixed

- Fixed missed disabled loading of wp-admin for local service

## [3.3.2] - 15.08.2025

### Changed

- Optimized error handling in Local listing

## [3.3.1] - 10.08.2025

### Changed

- Allow HTML-code for form descriptions
- Small style optimizations

### Fixed

- Fixed wrong spelling in 3 fields API form
- Fixed usage of file form

## [3.3.0] - 09.08.2025

### Added

- Added new form for 3 fields API

## [3.2.0] - 03.08.2025

### Added

- Added open and closing for directories

### Changed

- Hide previous error on next login
- Set expiration for transients to one day

### Fixed

- Fixed spelling of "colSpan"

## [3.1.2] - 02.08.2025

### Fixed

- Fixed detection of thumbnails for local directory listings

## [3.1.1] - 27.07.2025

### Changed

- Hide taxonomy meta box

### Fixed

- Fixed capabilities for REST API requests

## [3.1.0] - 23.07.2025

### Added

- Added option to set capability for directory credentials

## [3.0.3] - 02.07.2025

### Changed

- Return errors if directory listing object report them
- Lowercase any given URL before processing it

## [3.0.2] - 09.06.2025

### Changed

- "wplogo.png" is now allowed
- Optimized output of server errors
- Optimized loading screen
- Better check for real images in local listings

### Fixed

- Fixed faulty check for directories to hide on local listing

## [3.0.1] - 01.06.2025

### Fixed

- colspan => colSpan
- Fixed missing loading screen on empty response array
- Fixed login form which does not initiate the tree on request

## [3.0.0] - 31.05.2025

### Added

- Directory-wise loading added for better performance with large directories and deep directory trees
- Now compatible with WordPress Coding Standards
- And also successfully checked by PHPStan
- Added some file type specific icons

### Changed

- Changes some text for better understanding
- Multiple optimization for better performance
- Active folder is now marked
- Show hint if chosen directory is empty

## [2.4.1] - 24.05.2025

### Added

- Added option to hide actions for single file

## [2.4.0] - 13.05.2025

### Added

- Added base function to use a optional custom URL for the object
- Added more hooks

## [2.3.0] - 11.05.2025

### Added

- Added directory listing functions for better individual usage of archive entries
- Added multiple hooks

## [2.2.2] - 01.05.2025

### Changed

- Moved set_actions() to base object

## [2.2.1] - 15.02.2025

### Changed

- Changed table style to WP default tables

### Fixed

- Fixed error on reload of local listing

## [2.2.0] - 09.02.2025

### Added

- Added description for each listing object
- Added possibility to disable a listing object

### Changed

- Output of errors optimized

## [2.1.2] - 02.02.2025

### Fixed

- Fixed REST URL handling

## [2.1.1] - 02.02.2025

### Added

- Added taxonomy status messages

### Changed

- Optimized error handling if using directory archives

## [2.1.0] - 01.02.2025

### Added

- All texts are now translatable by the WordPress-plugin which uses this package via set_translations() on Init-object

### Changed

- Button to submit is active if all fields are filled
- Directory archive can now be disabled

## [2.0.2] - 26.01.2025

### Added

- Added form for simple URL input

### Changed

- Optimized some code fragments

## [2.0.1] - 25.01.2025

### Changed

- Remove terms on uninstallation of plugin which uses this library

## [2.0.0] - 25.01.2025

### Added

- Added support for directory archives where you can save the credentials of your external connections
- Added encryption for any credential you enter and save in the directory archive

### Changed

- Optimized loading times of scripts

## [1.0.0] - 10.12.2024

### Added

- Initial Release
