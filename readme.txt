=== Quick Translate POT/PO/MO ===
Contributors: Kasuga16
Donate link: https://www.paypal.me/kasuga16
Tags: translation, po, i18n, editor, tool
Requires at least: 5.0
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 2.8.2
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

"Quick Translate POT/PO/MO" is a tool for generating and modifying WordPress plugin translation files.

== Description ==
# Quick Translate POT/PO/MO Plugin Manual

## 1. Introduction

"Quick Translate POT/PO/MO" is a tool for generating and modifying WordPress plugin translation files.
It allows you to instantly see the effects of your changes and complete the following tasks directly in your browser.

* **Generate POT files (Translation Template)**: Extract translatable strings from a plugin's source code to create a template file.
* **Generate and Update PO files (Translation File)**: Create a new PO file for a specific language based on a POT file, or update an existing one.
* **Edit PO Files**: Directly edit translation strings in an existing PO file.
* **Generate MO Files (Binary File)**: Automatically create the binary MO file that WordPress uses when you save your PO file edits.
* **PO File Automatic Translation Tool**: It automatically translates the untranslated parts of a PO file using Google Translation or DeepL.
* **Download POT, PO, and MO Files**: Download each POT, PO, and MO file to your local directory.
* **Delete MO Files**: Remove unnecessary MO files.

---

## 2. How to Use

### Step 1: Generating a POT File

1. Go to the **"1. Generate POT file"** section.
2. Select the target plugin from the **"Select a Plugin"** dropdown.
3. Click the **"Generate POT"** button.
4. If a POT file already exists, a confirmation pop-up will appear.
➡ This will create a `[text-domain].pot` file in the plugin's `languages` directory.
---

### Step 2: Generating and Updating a PO File

1. Go to the **"2. Generate / Update PO file from POT"** section.
2. Select the target plugin from the **"Select a Plugin"** dropdown.
3. Click the **"Generate / Update PO"** button.

➡ This will generate a PO file (e.g., `ja.po`) based on your WordPress language settings.
➡ If the PO file already exists, the existing translations (msgstr) corresponding to the strings (msgid) in the POT file will be preserved in the updated PO file.
---

### Step 3: Editing a PO File and Generating an MO File

1. Go to the **"3. Edit PO file & Generate MO file"** section.
2. Select the target plugin from the **"Select a Plugin"** dropdown.
3. Click **"Load PO"** to display the PO file contents in a table.
4. Edit translations directly in the **"msgstr"** column.
5. Click **"Save Changes and Generate MO"** to save changes and create the MO file.

➡ Changes in the editor are saved to the PO file and the MO file is generated simultaneously only when you click the "Save Changes and Generate MO" button.
---

##For more effective translation work:
### Step 2.5: Automatically Translate a PO File

1. Click the **"Go to PO Auto Fill Tool"** button.
2. Select the target plugin from the **"Select a Plugin"** dropdown.
3. Choose either **Google API** or **DeepL API**.
4. Enter the corresponding **API key**.
5. Click the **"Preview Translation"** button.
6. Click the **"Save"** button to save the results to the PO file.
7. Click the **"Back to Quick Translate POT/PO/MO"** button to edit the saved PO file.

➡ To use this tool for automatic translation, you need to **register with Google Translation or DeepL and obtain an API key**. Both services can be used within their free usage limits.
---

#### Table Operations
* **msgid (Source String):** Original string (not editable).
* **msgstr (Translation):** Editable translation string.

#### Download A POT File
* Click the **"Download POT"** button to download the current POT file.

#### Download A PO File
* Click the **"Download PO"** button to download the current PO file.

#### Download A MO File
* Click the **"Download MO"** button to download the current MO file.

#### Deleting an MO File
* Click the **"Delete MO"** button to remove the current MO file.

---

== Installation ==
1. Upload via WordPress Dashboard:
    – In your WordPress dashboard, go to 'Plugins' → 'Add New'.
    – Search for "quick translate pot/po/mo" and click 'Install Now'.
    – Click 'Activate' once the installation is complete.
    – Go to the "Tools" -> "Quick Translate (POT/PO/MO)" page to access the features.

2. Manual Installation via FTP:
    – Download the plugin's zip file and extract it.
    – Connect to your server via FTP and navigate to the "wp-content/plugins/" directory.
    – Upload the extracted "quick-translate-pot-po-mo" folder to this directory.
    – Go to 'Plugins' in your WordPress dashboard and activate the plugin.
    – Go to the "Tools" -> "Quick Translate (POT/PO/MO)" page to access the features.

---

== Frequently Asked Questions ==
1. What is this plugin?
This is a tool that allows you to easily create and edit WordPress plugin translation files (POT, PO, and MO) directly in your browser.
You can complete all translation tasks without needing to use FTP software or specialized translation tools.
2. What are POT, PO, and MO files?
POT (Portable Object Template): This is a template file that contains all the source strings to be translated.
PO (Portable Object): This is the file you use for translation. You write your translated strings here.
MO (Machine Object): This is the binary file that WordPress actually uses to display the translated strings on your site.
It is compiled from the PO file.

3. Is the MO file generated automatically?
Yes, the MO file is automatically generated when you save the PO file.
4. Can I undo a mistake in my translation?
You can revert to the original state by reloading the page before saving your changes.
However, once a change is saved, you will need to manually edit the file to correct it.
5. Where are the translation files saved?
The generated and edited files are saved in your plugin's languages folder, in the format [textdomain]-[locale].po and [textdomain]-[locale].mo.

== Screenshots ==
1. The plugin's screen
2. The plugin's screen for editing PO files
3. The Automatic Translation Tool Screen

== Changelog ==

= 2.8.2 =
* Fixed sort original strings in byte order when generating MO files, as required by the GNU MO format.

= 2.8.1 =
* Fixed an issue where leading newlines in strings were hidden in the PO editor.

= 2.8.0 =
* Added a convenient top save button to the PO editor table for better user experience.
* Improved PO escaping and unescaping logic to prevent syntax issues with quotes and special characters.
* Upgraded the Auto Translation tool to use the new robust parser for accurate extraction of untranslated strings and plurals.
* Overhauled the PO parser with a robust line-by-line parser to ensure multi-line strings, headers, and comments are perfectly preserved without corruption during save operations.
* Enhanced the PO editor UI to visually display translation contexts and added clean disabled styling for unused plural form fields.
* Added full support for translation contexts (`msgctxt`). The plugin now correctly extracts contexts from functions like `_x()`, `_ex()`, `_nx()`, `esc_html_x()`, and `esc_attr_x()`, preserves them in POT/PO files.

= 2.2.0 =
* Optimized internal logic by centralizing helper functions.
* Fixed critical issues with HTML entity decoding and MO file generation.

= 2.1.2 =
* Fixed bugs related to special characters.

= 2.1.1 =
* Fixed bugs related to special characters.
* Made minor fixes.

= 2.1.0 =
* Added support for plural forms in translations.
* Made minor fixes.

= 2.0.0 =
* Added the auto translatable tool using Google API or DeepL API.
* Made minor fixes.

= 1.1.1 =
* Fixed bugs related to special characters.

= 1.1.0 =
* Moved JS and CSS into external files.
* Added the ability to download MO files.
* Made minor fixes.

= 1.0.0 =
* Initial release.
* Added core functionality for generating POT/PO/MO files and editing PO files.
* The code has been optimized and internationalization support has been added.