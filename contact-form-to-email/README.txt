=== Contact Form Email ===
Contributors: codepeople
Donate link: https://form2email.dwbooster.com/download
Tags: contact form,contact,email,contact form database,ai
Requires at least: 3.0.5
Tested up to: 7.2
Stable tag: 1.3.81
License: GPLv2
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Contact form with visual builder, database & CSV export, GDPR privacy tools, AI replies, and WordPress Abilities API / MCP integration.

== Description ==

Contact Form to Email features:

	► Email delivery & notifications	
	► AI FAQ Assistant & Human Handoff (WP 7.0+ Core AI Client) — inline or site-wide floating button
	► Resilient AI Model Fallback Chain & Live AI / Channel Bridges Diagnostics
	► Direct email reply with optional AI assistant (WordPress AI Connectors or free keyless service)
	► Saves messages into database (or Email-Only / Zero-Storage mode)
	► Built-in GDPR & WordPress Privacy tools (Export, Erase, Retention, IP Anonymization)
	► WordPress Abilities API & MCP Adapter integration for AI agents (WP 6.9+)
	► Export to Excel / CSV
	► Printable list of messages
	► Visual drag and drop form builder	
	► Anti-spam captcha	
	► Field validation
	► Printable reports
	► One-click contact form
	► Classic and AJAX submission available
	► Automatic email reports
	► ... and more features (see below)

**Contact Form to Email** is a powerful and easy-to-use WordPress plugin to create **contact forms**, **send their data to email addresses**, and **reply directly from the admin dashboard with optional AI assistance**.

**Contact Form to Email** also **saves the contact form data into a database** (with full WordPress Privacy & GDPR controls, or optional Zero-Storage mode), provides **printable reports**, and includes the option to **export selected data to CSV/Excel** files.

= Contact Form to Email Main Features: =

* **GDPR & WordPress Privacy Compliance:** Full integration with WordPress core privacy tools—including dynamic **Privacy Policy Guide** text (`Settings > Privacy > Policy Guide`), paginated **Personal Data Exporter** (`Tools > Export Personal Data`), and **Personal Data Eraser** (`Tools > Erase Personal Data`) supporting both permanent deletion and anonymization (preserving aggregate report counts).
* **Data Retention, IP Anonymization & Zero-Storage Mode:** Configure automatic daily WP-Cron retention cleanup (30, 90, 180, 365 days, or custom 1–3650 days, plus on-demand cleanup), anonymize IP addresses with WordPress core's `wp_privacy_anonymize_ip()`, disable referrer URL storage for stricter data minimization, or enable **Email-Only / Zero-Storage mode** to deliver submissions by email without writing personal data to the database.
* **Privacy-Friendly Cookies:** Contact forms do not set tracking or advertising cookies. When the optional visual Classic Captcha is enabled, only a single strictly necessary functional cookie (`rand_code`) is set with a 30-minute lifetime (`HttpOnly`, `SameSite=Lax`, and `Secure` over HTTPS) and immediately expired upon submission.
* **WordPress Abilities API & MCP Adapter Integration (WP 6.9+):** Registers 12 typed abilities under the `contact-form-to-email` category compatible with WordPress core's Abilities API and the official WordPress MCP Adapter default server (`/wp-json/mcp/mcp-adapter-default-server`). Includes an admin settings panel under **Settings & Tools > AI & MCP Integration** with Read-Only (default), Full Access, and Disabled modes, strict `manage_options` capability enforcement, and an opt-in Submission PII Access gate.
* **AI FAQ Assistant & Seamless Human Handoff (WordPress 7.0+):** Opt-in per-form AI Support Assistant powered natively by WordPress 7.0+'s Core AI Client (`wp_ai_client_prompt()`) and **Settings > Connectors** (zero separate API key storage). Ground answers strictly in your business summary, manual Q&A pairs, and selected published WordPress pages using lightweight local retrieval. Display it inline above the contact form or as a **Site-Wide Floating Button** across your website with built-in **In-Drawer Human Submission** or **Contact Page Redirect** (zero-cookie `sessionStorage` pre-fill). Includes an ordered **Primary / Fallback #1 / Fallback #2** model chain with automatic cooldown protection, EU AI Act Article 50 transparency badge, rate limits, daily request budgets, and automatic zero-lead-loss fallback to your standard contact form.
* **Direct Email Reply with Optional AI Assistant:** Reply to bookings and contact messages directly from the WordPress admin messages list. Works out of the box with a free, keyless AI service (`text.pollinations.ai`), and on WordPress 7.0+ lets administrators optionally switch to any configured **WordPress AI Connector** with model fallback and live diagnostics.
* **Email delivery / notifications:** The contact form data is sent by email to one or more email addresses. It also supports configuring auto-replies to the user who filled out the contact form.
* **Form data saved into the database:** Avoid losing submissions and keep a complete record of received contact form messages.
* **Printable list of messages:** View the list of messages received from the contact form within a selected date range and print it.
* **Export data to CSV/Excel:** Export contact form data to a standard format that can be used by other applications. Export email addresses and other contact form data using date and text search filters.
* **Automatic reports:** Generate automatic reports of contact form usage and submitted data, including daily submission reports, cumulative hourly reports, and printable reports for specific fields to help you understand your data.
* **Automatic email reports:** Send automatic reports to specified email addresses on a regular schedule.
* **Form validation:** Set validation rules for each contact form field to keep your data clean.
* **Anti-spam protection:** Built-in invisible anti-spam protection and local captcha image verification. No need to rely on external services for contact form anti-spam protection.
* **Drag and drop contact form builder:** An intuitive contact form builder for customizing form fields, GDPR acceptance checkboxes, and validation rules.
* **Customizable email messages:** Specify the text of the contact form email notifications. Supports both plain text and HTML-formatted emails.
* **Multi-language support:** The contact form builder allows you to enter field labels and validations in any language, with full support for special characters.
* **Classic and AJAX submission:** After clicking the submit button, the user can be redirected to a "Thank You" page, or a "Thank You" message can be displayed on the same form page without refreshing it. This can be configured in the settings.
* **Enable/Disable notifications:** Both email notifications to administrators and email confirmations to users can be optionally enabled or disabled from the settings area.

= WordPress Abilities API & MCP Adapter Integration =

On WordPress 6.9 and later, Contact Form to Email automatically registers the `contact-form-to-email` ability category and 12 typed abilities (with JSON Schema input/output definitions and Read-Only / Write / Destructive annotations) that work natively with the official **WordPress MCP Adapter** (`wordpress/mcp-adapter`) and the WordPress Abilities REST API (`/wp-json/wp-abilities/v1/abilities`):

* **Read-Only Abilities (exposed by default in Read-Only mode):** `site-overview` (MCP Resource `cfte://overview`), `list-forms`, `get-form`, `get-stats`, `get-privacy-settings`, and `diagnose-email` (checks SMTP, domain alignment, and SPF/DMARC/MX DNS records).
* **PII-Gated Abilities (blocked by default until admin opt-in):** `list-messages` (search & paginate submissions) and `reply-to-message` (send and log email replies — also requires Full Access mode).
* **Write & Destructive Abilities (hidden in Read-Only mode; available in Full Access mode):** `create-form`, `create-form-draft-page` (creates a Draft page only for human review before publishing), `delete-message`, and `run-retention-cleanup`.

Configure exposure modes (**Read-Only**, **Full Access**, or **Disabled**), toggle **Submission PII Access**, toggle REST exposure, copy endpoint URLs, and inspect live exposure status for all 12 abilities under **Contact Form to Email > Settings & Tools > AI & MCP Integration**. All abilities strictly require the `manage_options` capability and gracefully do nothing on WordPress versions prior to 6.9.

= External Services =

This plugin is designed to work locally without connecting to external services by default. All AI integrations are strictly opt-in and disabled until explicitly enabled by a site administrator:

* **Pollinations.ai Text API (`https://text.pollinations.ai/`):** Used only if an administrator explicitly turns **On** the optional **AI Reply Assistant** toggle inside the Messages reply modal, keeps **Free Keyless AI** selected, and clicks **Generate with AI** (or checks the optional connectivity test in AI Diagnostics). When triggered, the plugin sends your WordPress site name, the selected submission text, and the administrator's reply instructions to `text.pollinations.ai` solely to generate a draft email reply. This service is never triggered by frontend visitors.
  * Service website & terms: https://pollinations.ai/
  * Privacy information: https://pollinations.ai/privacy

* **WordPress Core AI Client & Connected AI Providers (WordPress 7.0+):** When running WordPress 7.0 or later and an administrator configures an AI provider plugin under **Settings > Connectors** (such as OpenAI, Anthropic, or Google Gemini) and opts in to either (a) switching the **Admin AI Reply Assistant** to **WordPress AI Connectors**, or (b) enabling the **AI FAQ Assistant** on a form or site-wide, the plugin delegates text generation through WordPress core's `wp_ai_client_prompt()` API. The plugin does not store provider API keys directly.
  * **When data is sent:** (1) Admin Reply drafts send the site name, selected submission text, and admin instructions when an editor clicks **Generate with AI**; (2) Public AI FAQ Assistant sends the visitor's question, up to 6 recent chat turns, and relevant snippets from the configured public knowledge base when a visitor submits a question; (3) AI Diagnostics sends a minimal `"OK"` connectivity probe when an administrator clicks **Run AI & Bridges Diagnostic**.
  * **Provider terms & privacy:** Data is transmitted only to the provider connector(s) installed and authorized by the site administrator under **Settings > Connectors** (for example: Google AI https://ai.google.dev/gemini-api/terms, OpenAI https://openai.com/policies, Anthropic https://www.anthropic.com/legal/privacy). When enabled, the plugin automatically updates the suggested disclosure text under **Settings > Privacy > Policy Guide**.

= Contact Form to Email - More Features = 
 
There are also commercial versions of Contact Form to Email with additional features available at https://form2email.dwbooster.com/download
 
The commercial version can be converted into a payment form or booking form with integration for multiple payment gateways: PayPal Standard, PayPal Pro, Stripe, Authorize.net, Skrill, Mollie / iDEAL, TargetPay / iDEAL, SagePay, RedSys TPV, and Sage Payments. Payments are SCA-ready (Strong Customer Authentication) and compatible with the EU Payment Services Directive (PSD2).
 
The commercial version also features an ultra-powerful visual form builder, file upload fields, conditional logic, multi-page forms, WooCommerce integration, Mailchimp integration, Clickatell and Twilio SMS integration, iCal attachments, signature fields for signing with a mouse or directly on touchscreens, and more.

= Contact Form to Email Messages List =

The messages list helps you review past contact form submissions, reply directly to users, and print or export records. It includes a search/filter form with the following options:

* **Search for:** Search for specific text within the contact form messages.
* **From ... To:** Date range to include in the list and reports.
* **Item:** If you have more than one contact form, select whether to view results from a specific contact form or from all forms.
* **Filter:** Displays the list according to the selected filters and options.
* **Export to CSV:** Exports the CSV data according to the selected filters and options.

Each message in the list includes quick action buttons:

* **Reply (with optional AI Assistant):** Opens a reply modal pre-filled with the user's email address and original submission. If you opt in to the AI Reply Assistant, you can type brief instructions (e.g., *"Confirm the booking for Tuesday at 10 AM"*) and click **Generate with AI** to draft a complete reply using a free, keyless AI service. Sent replies are automatically appended to the message record for easy tracking.
* **Edit:** Modify the stored submission data.
* **Delete:** Remove individual or marked submissions.

The exported CSV file contains a header row with the field names, followed by one contact form submission per row, with one form field in each column. This allows you to easily import the data into other applications or select only the columns/fields you need (for example, selecting only email addresses). A CSV file can be opened and managed directly in Excel.

The list of contact form messages is shown below the search area. A **Print** button below the list formats the messages into a printer-friendly view.

= The Contact Form Reports =

The reports section lets you **analyze the usage of your contact forms** and the data entered into them. The first section contains a filter bar similar to the one on the messages list page. Below the filters, three graphical reports are available:

* **Submissions per day:** Displays a line graph showing how many contact form submissions were received each day within the selected date range. This report can be used to evaluate contact form peaks and measure the impact of marketing campaigns.

* **Submissions per hour:** Displays a line graph showing how many contact form messages were received during each hour of the day across all messages in the selected date range. This report helps identify peak hours so you can focus support resources accordingly.

* **Report of values for a selected field:** Select any contact form field or metadata field (such as date, IP address, or hour) to see how many times each value has been entered or selected. This is very useful if your form is used as a poll to gather feedback, making it easy to generate reports on selectable fields and better understand your customers' profiles and needs.

A **Print** button at the bottom of the page lets you print the value report for the selected contact form field in a printer-friendly format.

= Automatic Email Reports =

The Contact Form to Email plugin supports two types of automatic (periodic) email reports:

* **Global Email Reports:** Configured under **Settings & Tools**. This option sends a report containing new submissions across all forms every specified number of days.

* **Form Email Reports:** Configured on the settings page of each individual form. This option sends a report containing new submissions for that specific form every specified number of days.

Reports are attached as a CSV/Excel file to the emails. In both cases, you can specify the destination email addresses, email subject, email text, and report interval. More information is available in the "Other Notes" section.


= Language Support =

The Contact Form to Email plugin is compatible with all character sets. The troubleshoot area contains options to change the encoding of the plugin database tables if needed. Multiple translations are already included in the plugin.

= Form Builder & AI-Assisted Replies =

The plugin includes a visual drag-and-drop form builder to add, modify, and delete text fields, textareas, email fields, and GDPR acceptance checkboxes with their respective validations, plus an optional AI-assisted email reply system directly inside the bookings/messages list.


== Installation ==

To install Contact Form to Email, follow these steps:

1. Download and unzip the Contact Form to Email plugin.
2. Upload the entire `contact-form-to-email/` directory to the `/wp-content/plugins/` directory.
3. Activate the Contact Form to Email plugin through the **Plugins** menu in WordPress.
4. Configure the contact form settings under **Contact Form to Email** in the WordPress admin menu.
5. To insert the contact form into a page or post, use the **Contact Form to Email** Gutenberg block, the Publish Wizard, or the shortcode `[CONTACT_FORM_TO_EMAIL id="1"]`.

== Frequently Asked Questions ==

= Where do I report security bugs found in this plugin? =

Please report security bugs found in the source code of the Contact Form to Email plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/b5999dcd-5fdc-4659-bd6c-8739770b7b7f). The Patchstack team will assist you with verification, CVE assignment, and notifying the developers of this plugin.

= Q: Are the forms GDPR compliant and integrated with WordPress Privacy tools? =

A: Yes. Contact Form to Email includes built-in GDPR and WordPress Privacy tools under **Contact Form to Email > Settings & Tools > Privacy & GDPR Compliance**:

* **WordPress Privacy Policy Guide:** Automatically provides suggested privacy policy text under **Settings > Privacy > Policy Guide** tailored to your live settings (retention period, IP logging/anonymization, captcha cookie usage, database storage mode, and AI Reply Assistant status).
* **Export & Erase Personal Data:** Fully integrated with WordPress **Tools > Export Personal Data** and **Tools > Erase Personal Data**. You can choose whether erasure permanently deletes matching submissions or anonymizes personal data while keeping aggregate submission counts for Reports.
* **Automatic Data Retention:** Schedule automatic daily WP-Cron cleanup to delete submissions older than 30, 90, 180, 365, or a custom number of days (plus a one-click **Run Cleanup Now** action).
* **IP Anonymization & Data Minimization:** Turn off IP logging per form, or enable **IP address anonymization** (`wp_privacy_anonymize_ip()`). You can also disable storing the submitting page's referrer URL.
* **Consent Checkbox:** Add an **Acceptance / GDPR** checkbox field directly in the visual Form Builder.
* **No Tracking Cookies:** No tracking or advertising cookies are set. If Classic Captcha is enabled, only a strictly necessary functional cookie (`rand_code`) is set with `HttpOnly` and `SameSite=Lax` flags and expired immediately after submission.

= Q: Can I use the plugin without storing submissions in the database (Zero-Storage / Email-Only mode)? =

A: Yes. Go to **Contact Form to Email > Settings & Tools > Privacy & GDPR Compliance** and set **Database storage mode** to **Email-only / Zero-storage mode**. New submissions will be delivered directly by email (both administrator notifications and customer auto-replies) without writing personal data to the WordPress database. Note that submissions sent while Zero-Storage mode is active will not appear in Messages, Reports, or CSV exports.

= Q: How do I export or erase a user's personal data upon request? =

A: Use WordPress's built-in privacy screens under **Tools > Export Personal Data** or **Tools > Erase Personal Data** and enter the requester's email address. Contact Form to Email automatically locates all matching submissions (both in the notification email column and inside submitted form fields) and exports or deletes/anonymizes them in paginated batches.

= Q: Do I need an API key or paid account to use the AI Reply Assistant? =

A: No. The AI Reply Assistant in the messages list is disabled by default (opt-in). When enabled by an administrator, it works out of the box using a free, keyless AI service (`text.pollinations.ai`) without requiring an API key or external account. On WordPress 7.0+, if you have configured an AI provider under **Settings > Connectors**, you can optionally switch the AI Reply Assistant to your WordPress AI Connector directly inside the reply modal or under **Settings & Tools**.

= Q: How does the AI FAQ Assistant & Site-Wide Floating Button work? =

A: On WordPress 7.0+ with any text-capable provider configured in **Settings > Connectors**, open any form and go to **Step 7: AI Assistant** to enable it, enter your business summary, add Q&A pairs, and optionally select published WordPress pages. You can display it inline above the form or as a floating drawer. To display the floating button across all pages of your site, select your form under **Settings & Tools > AI Models, Reply Engine & Diagnostics > Site-Wide Floating AI Assistant** and choose either the built-in **In-Drawer Contact Form** or **Redirect to Contact Page URL** (which transfers the chat summary via `sessionStorage` with zero cookies). You can also configure **Primary / Fallback #1 / Fallback #2** models and test live availability using **Run AI & Bridges Diagnostic**.

= Q: How does the WordPress Abilities API & MCP Adapter integration work? =

A: On WordPress 6.9+, Contact Form to Email registers 12 typed abilities under the `contact-form-to-email` category for use with WordPress core's Abilities API and the official WordPress MCP Adapter default server (`/wp-json/mcp/mcp-adapter-default-server`). By default, MCP exposure is set to **Read-Only** so authenticated administrators can inspect forms, aggregate statistics, GDPR settings, and email deliverability diagnostics without allowing write or destructive actions. You can switch between **Read-Only**, **Full Access**, and **Disabled** under **Contact Form to Email > Settings & Tools > AI & MCP Integration**.

= Q: Are visitor messages and permissions protected when using MCP / AI agents? =

A: Yes. Every ability in the free version strictly requires the `manage_options` administrator capability, and raw visitor message abilities (`list-messages` and `reply-to-message`) are **blocked by default** behind a separate **Submission PII Access** toggle. When enabled, the WordPress **Privacy Policy Guide** automatically includes a disclosure note. Additionally, page creation via `create-form-draft-page` always saves pages as **Drafts** so an administrator reviews them before publishing.

= Q: How can I add specific fields into the email message? =

A: There is a tag named `<%INFO%>` that is replaced with all the information submitted from the contact form. However, you can also use optional tags for specific fields in the contact form.

To do this, click the desired field in the form builder and look for the read-only setting named **"Field tag for the message (optional):"**. Copy and paste that tag into the contact form email message text; after form submission, the tag will be replaced with the text entered in that form field.

The tags have this structure (example): `<%fieldname1%>`, `<%fieldname2%>`, `<%fieldname3%>`, ...

More info and supported tags at https://form2email.dwbooster.com/faq#q81

= Q: Can I add a reference to the item number (submission number) into the email? =

A: Yes. Use the tag `<%itemnumber%>` in the email content. That tag will be replaced by the contact form submission item number.


= Q: I'm having problems with non-Latin characters in the contact form. =

A: Use the "Troubleshoot Area" to change the character encoding. Try the UTF-8 option first.


= Q: I'm getting this message: "Destination folder already exists". What is the solution? =

A: The free version must be deleted before installing the pro version.

If you are uploading a new version via **Plugins > Add New > Upload** and a previous version is still installed, delete the previous version first. This is a safe step; the plugin's data and settings will not be lost during the process.

Another alternative is to overwrite the plugin files through an FTP connection. This is also a safe step.


= Q: How do I edit or remove the form title / header? =

A: In the form builder within the administration area, click the **"Form Settings"** tab. That area allows you to edit the form title and header text, as well as choose different alignments for the field labels.

= Q: Can I align the form horizontally in two or more columns? =

A: In the form editor, click a field and use the visual **Field Width** picker (100%, 50%, 33%, 25%) or locate the setting named **"Add Css Layout Keywords"** and enter `column2`, `column3`, or `column4`.

For example, if you want to place two fields on the same horizontal line, select 50% (or enter `column2`) for both fields.

= Q: What does each field in the contact form settings area mean? =

A: For each contact form, you can edit the following settings:

**Form Processing / Email Settings:**

* **Send email "From":** Indicates whether the email will be sent from a fixed email address or from the email address entered by the customer. This is explained in more detail in the "Other Notes" section.
* **"From" email:** The email address used as the "From" address in notifications (when using a fixed "From" address).
* **Destination emails (comma separated):** List of administrators who will receive the email notification.
* **Email subject:** Subject of the notification email sent after form submission.
* **Include additional information?:** Optional information about the user's IP address and server time (can be anonymized globally under **Settings & Tools > Privacy & GDPR Compliance**).
* **Thank you page (after sending the message):** After submitting the form, the user can be redirected to a page on your website (usually a "Thank You" page). Enter the page URL in this field.
* **Email format?:** Select whether the email will be sent as plain text or HTML-formatted.
* **Message:** Content of the notification email that you will receive after each submission of the contact form. Keep the tag `<%INFO%>`, which will be replaced automatically with the form data sent by the user.

**Form Builder:** The drag-and-drop contact form builder. It is explained in detail in the "Other Notes" section.

**Submit Button:** Specify the label of the contact form submit button (no need to add it manually from the visual contact form builder). Also contains settings and instructions for further customizing the submit button and form CSS styles.

**Validation Settings:** Contains the text strings used for contact form validations. You can easily translate them into other languages.

**Email Copy to User:**

* **Send confirmation/thank you message to user?:** Select whether you want to send a confirmation/thank-you message to the user.
* **Email field on the form:** Select the field that contains the user's email address on the contact form.
* **Email subject:** Subject of the confirmation email sent to the user.
* **Email format?:** Select whether the email will be sent as plain text or HTML-formatted.
* **Message:** Content of the confirmation email sent to the user. The tag `<%INFO%>` will be replaced by the information submitted through the contact form.

**Captcha Verification:**

* **Use Captcha Verification?:** Select whether a captcha image will be used on the contact form to prevent spam.
* **Width:** Width of the captcha image.
* **Height:** Height of the captcha image.
* **Chars:** How many characters will appear in the captcha image.
* **Min font size:** Minimum font size used (randomized).
* **Max font size:** Maximum font size used (randomized).
* **Preview:** Preview for checking how the captcha image will look.
* **Noise:** Amount of noise to make the captcha stronger.
* **Noise Length:** Length of the noise lines to modify its appearance.
* **Background:** Background color.
* **Border:** Border color.
* **Font:** Base font used to render the text (four options included).

**Automatic Reports (Send submissions in CSV format via email):** Contains settings to automatically send reports at a specified interval containing the data of all contact forms submitted during that period. Report settings are explained in detail under "Other Notes" (see "Customizing the automatic email reports"). Note: All submissions are stored in the contact form database (unless Zero-Storage mode is enabled), so they can be easily recovered when needed.

= Q: Can I get the URL of the page where the form was displayed before submission? =

A: Yes, you can add the tag `<%referrer%>` to the email content, and it will be replaced with the URL of the page where the form was displayed and submitted (unless referrer storage is disabled in **Settings & Tools > Privacy & GDPR Compliance**).

= Q: How can I apply CSS styles to the contact form fields? =

A: To modify the **overall styles of the contact form fields and labels**, add the needed styles in the **"Settings & Tools > Customization Area > Add Custom Styles (CSS)"**:

* **Change the styles of all field labels:**

        #fbuilder, #fbuilder label, #fbuilder span {
        color: #00f;
        }

* **Change the styles of all input and textarea fields:**

        #fbuilder input[type=text], #fbuilder textarea, #fbuilder select {
        border: 2px solid #00f;
        }

* **Change the contact form submit button:**

        #fbuilder .pbSubmit {
        color: #00f;
        font-weight: bold;
        }

* **Change the contact form title and header description:**

        #fbuilder .fform h1 {font-size:32px;}
        #fbuilder .fform span {font-size:16px;}

**To modify only a specific field in the contact form:**

* **Step #1:** In the contact form builder, click a field to edit its details and find the setting named **"Add CSS Layout Keywords"**.
* **Step #2:** Add a class name into that field so the style specified in the CSS class will be applied to that field.
* **Step #3 (Note):** Don't add raw CSS rules directly in the form builder—enter only the name of a CSS class.
* **Step #4:** Place the CSS class definition either into the **"Customization Area > Add Custom Styles (CSS)"** section, your theme's CSS file, or `wp-content/plugins/contact-form-to-email/css/stylepublic.css`.

**Examples:** Add a class named `specialclass` into the setting **"Add CSS Layout Keywords"** and add one of these CSS rules: 

* For changing the field label:

        .specialclass label {
        color: #00f;
        }

* For changing the input or textarea of the field:

        .specialclass input[type=text], .specialclass textarea, .specialclass select {
        border: 2px solid #00f;
        }

To see the modifications on the public contact form, you may need to refresh the page or clear the browser cache so old CSS styles aren't loaded from cache.


== Other Notes ==

**Replying to contact form messages with AI:** Go to the **"Messages"** section and click the **"Reply"** button next to any submission. A modal window will open with the recipient's email address and original message pre-loaded. You can optionally enable the **AI Reply Assistant**, enter brief instructions in the **AI Assistant Instructions** box, and click **Generate with AI** to automatically compose a response without needing an API key, then click **Send Reply**.

**Opening the contact form messages in Excel:** Go to either the "Reports" or "Messages" section and click the button labeled **"Export to CSV"**. CSV files can be opened in Excel—just double-click the downloaded CSV file, and it will display the selected contact form submissions, one per line.

**Deleting a contact form message:** Go to the "Messages" section and use the **"Delete"** button for the contact form message you want to delete. Each row in that list represents a contact form submission.

**Getting the contact form email from the user:** The "From" address used is a fixed email address specified in the contact form settings, which helps prevent emails from being classified as spam. However, when you click "Reply" in your email client, the user's email address will appear automatically as the recipient because the `Reply-To` header is set for this purpose.

**Customizing the captcha image:** The captcha image used in the contact form is 100% implemented inside the plugin, so you don't need to rely on third-party services or servers. In addition to the settings for customizing the captcha design, you can also replace the font files located in the `contact-form-to-email/captcha/` folder.

**Contact form email format:** Notification emails sent from the contact form can be either plain-text or HTML emails. Plain-text emails are preferred in most cases since they are easier to edit and are more likely to pass anti-spam filters.

**Contact form Clone button:** The Clone button duplicates a complete contact form along with its settings. The contact form messages/emails and statistics are not duplicated.

= Custom contact form submit button =  

There is a settings section in each form that allows you to specify the label of the submit button. 

The `class="pbSubmit"` selector can be used to modify the button styles. 

The styles can be applied in any of the CSS files of your theme or added in **"Contact Form to Email > Settings & Tools > Customization Area > Add Custom Styles (CSS)"**.

For further modifications, the submit button is located at the end of the file `cp-public-int.inc.php`.

For general CSS style modifications and examples, check this FAQ entry: https://form2email.dwbooster.com/faq#q82


= Customizing the automatic email reports =  

The settings for the email reports (both global and per-form reports) include the following configuration fields:

* **Enable Reports?:** Option for enabling or disabling the reports.
* **Send report every:** Indicate how often (in days) the reports will be sent.
* **Send after this hour (server time):** Approximate time at which the reports will be sent, based on server time. Some site activity is needed to trigger report delivery, or you can set up a cron job for exact delivery timing.
* **Send email from:** The "From" email address used for the reports. Avoid `@aol.com` and `@hotmail.com` "From" addresses to prevent anti-spam filtering issues.
* **Send to email(s):** The list of email addresses (comma-separated) that will receive the reports.
* **Email subject:** Subject of the email sent with the Contact Form to Email reports.
* **Email format?:** Format of the email sent with the reports (HTML or Plain Text). In most cases, plain text is easier to set up and encounters fewer issues with anti-spam services.
* **Email Text (CSV file will be attached):** Content of the email that will contain the Contact Form to Email reports. The reports will be attached in CSV format.

= The contact form database =  

The messages received via the contact form are stored in the WordPress database table `wp_cftemail_messages` (unless Email-Only / Zero-Storage mode is enabled). You can export that data as automatic email reports or in CSV/Excel format from the messages list area. If needed, you can also query that table directly for further processing of the contact form data.

= Importing messages =  

There is an option to import messages into the Contact Form to Email plugin, located below the messages list and labeled **"Import CSV"**.

Messages can be imported from a comma-separated CSV file: one record per line, one field per column. **Do not use a header row with the field names.**

The first 3 columns in the CSV file are the **time, IP address, and email address**. If you don't have this information, leave the first three columns empty. After those initial columns, the fields (columns) must appear in the same order as in the form.

Sample format for the CSV file:

    2013-04-21 18:50:00, 192.168.1.12, john@sample.com, "john@sample.com", "sample subject", "sample message"
    2013-05-16 20:49:00, 192.168.1.24, jane.smith@sample.com, "jane.smith@sample.com", "other subject", "other message"

= "From" address used for the emails =  

In the **"Form Processing / Email Settings"** section, the first setting is named **Send email "From"** and has the following options:

* **From fixed email address indicated below - Recommended option:** If you select "From fixed...", the customer's email address will appear in the "To" address when you hit "Reply". This is the recommended setting to avoid mail server restrictions.

* **From the email address indicated by the customer:** If you select "From customer email", the customer's email will appear visually as the sender when you receive the email, but this is not supported by all hosting providers and can trigger spam filters, so it is not recommended in most cases.

= The drag and drop contact form builder =  

The Form Builder lets you add, edit, and remove fields in the contact form and specify validation rules (required fields, email fields, etc.). 

The following field types are currently available in the version published in the WordPress directory:

* **Single Line Text:** Classic one-line text input.
* **Email:** Validates that the email address has a valid format.
* **Paragraph Text:** Classic multi-line (`textarea`) text input.
* **Acceptance / GDPR Checkbox:** Required consent checkbox for terms and privacy acceptance.

In other versions of the plugin, the following fields are also available: Numeric field with specific validations, Date-picker, Checkboxes, Multiple Choice Radio buttons, Dropdown / Select, Upload file fields, Password, Phone with specific validations, static texts, section breaks, and page breaks for multi-page contact forms.

**Other features in the contact form builder:**

 * **Equal fields validation:** Use it, for example, to confirm that the email or text typed in two different fields is identical. Valid for "Single Line Text" and "Email" fields.

 * **Dependent fields:** Use this feature to show/hide fields (any field type) based on the selection made in other fields (checkboxes, radio buttons, or select/drop-down fields). This feature isn't fully available in this version since the related selection fields aren't included.

== Screenshots ==

1. Adding fields to the contact form
2. Editing fields from the contact form
3. Contact form processing settings
4. Contact form validation settings
5. Inserting a contact form into a page
6. Built-in captcha image anti-spam protection
7. Form builder
8. IA Assisted Replies
9. Additional add-ons
10. GDPR & WordPress Privacy tools
11. AI Agents & MCP Integration

== Changelog ==

= 1.3.81 =
* Added WordPress 7.0+ Core AI Engine (`classes/cp-ai-engine.inc.php`) using native `wp_ai_client_prompt()` and **Settings > Connectors** (no separate API key storage), with a 3-slot **Primary / Fallback #1 / Fallback #2** model chain, provider-aware Smart Defaults (e.g., `gemini-3.5-flash-lite` -> `gemini-helium` -> `gemini-4-carbon`), automatic degraded-model cooldown transients, and 24-hour failover telemetry.
* Added **AI & External Channel Bridges Diagnostic** tool under **Settings & Tools** (`wp_ajax_cfte_run_ai_diagnostic`) to verify WordPress AI Client readiness, active Connectors, live per-slot model probes, optional Pollinations.ai connectivity, and extensible bridge checks (`cfte_ai_diagnostic_checks`).
* Upgraded the Messages **AI Reply Assistant** modal so administrators on WordPress 7.0+ can optionally switch between configured **WordPress AI Connectors** and the free keyless `text.pollinations.ai` service, with dynamic privacy notices and model/fallback attribution.
* Added opt-in per-form **AI FAQ Assistant & Human Handoff** (`classes/cp-ai-chat.inc.php`, `js/cfte-ai-chat.js`) under Form Settings **Step 7: AI Assistant**, featuring local grounded Knowledge Base retrieval (business summary, up to 30 Q&A pairs, up to 10 published pages), EU AI Act Article 50 disclosure badge, optional pre-chat GDPR consent, per-IP rate limits, session turn limits, daily request budgets, read-only REST + automatic AJAX fallback transport, and zero-lead-loss form handoff.
* Added **Site-Wide Floating AI Assistant** option under **Settings & Tools** with page/path exclusions, automatic deduplication on form pages, and both **Built-in In-Drawer Contact Form** submission (honoring Privacy/GDPR & Zero-Storage mode) and **Contact Page Redirect** (`sessionStorage` auto-prefill, zero cookies).
* Updated **WordPress Privacy Policy Guide** (`classes/cp-privacy.inc.php`) and `README.txt` External Services documentation to accurately reflect active WordPress AI Connectors and public AI FAQ Assistant disclosures.
* Hardened Classic Captcha (`captcha/captcha.php` and `cp-main-class.inc.php`) with `wp_rand()`, enforced parameter bounds, server-side minimum length verification, and constant-time `hash_equals()` checks.
* Shortened Form Settings tab labels (**Autoreply**, **Antispam**, **AI Assistant**) for crisp single-row navigation.

= 1.3.80 =
* Added WordPress Abilities API (WP 6.9+) & official WordPress MCP Adapter integration via `classes/cp-abilities.inc.php`, registering the `contact-form-to-email` category and 12 typed abilities (`site-overview` resource, `list-forms`, `get-form`, `list-messages`, `get-stats`, `get-privacy-settings`, `diagnose-email`, `create-form`, `create-form-draft-page`, `reply-to-message`, `delete-message`, and `run-retention-cleanup`).
* Added **AI & MCP Integration** settings card under **Settings & Tools** with live Abilities API / MCP Adapter detection badges, copyable MCP and REST endpoints, 3-tier exposure modes (**Read-Only** default, **Full Access**, **Disabled**), opt-in **Submission PII Access** toggle (off by default), REST API exposure toggle (`show_in_rest` parity for WP 6.9, 7.0, and 7.1+), and a live exposure status table.
* Enforced strict `manage_options` capability checks on all plugin abilities and added automatic **Privacy Policy Guide** disclosure when MCP Submission PII Access is enabled.
* Refactored message reply delivery into a shared `send_message_reply()` method and exposed `diagnose_email_health()` publicly for reuse across the admin UI and Abilities API.

= 1.3.79 =
* Added full WordPress Privacy API integration: dynamic Privacy Policy Guide text, paginated Personal Data Exporter, and Personal Data Eraser (supporting Delete and Anonymize modes).
* Added Privacy & GDPR Compliance settings under Settings & Tools: automatic daily WP-Cron data retention cleanup (with on-demand cleanup), IP address anonymization via `wp_privacy_anonymize_ip()`, referrer URL minimization toggle, and optional Email-Only / Zero-Storage mode.
* Improved ePrivacy cookie handling: removed unnecessary PHP session starts when Classic Captcha is disabled, aligned `rand_code` cookie TTL with the 30-minute transient, added `HttpOnly`, `SameSite=Lax`, and `Secure` flags, and fixed cookie expiration on form submission.
* Consolidated duplicated admin inline CSS into dedicated stylesheets (`css/cfte-admin-ui.css`, `css/style.css`, and `css/cfte-block-editor.css`) and removed legacy Google CDN script fallback.

= 1.3.78 =
* Interface update (modernized easy to use low friction dashboard)

= 1.3.77 =
* Styles update

= 1.3.76 =
* Form builder styles update

= 1.3.75 =
* New form builder

= 1.3.74 =
* New modern interface

= 1.3.73 =
* Stronger permissions checking

= 1.3.72 =
* AI assistance improved

= 1.3.71 =
* Added direct email reply feature in the messages/bookings list.
* Added free, keyless AI Assistant to automatically generate email replies from the messages list.
* Improved messages list table layout, email auto-detection, and modal styling.

= 1.3.70 =
* Interface updates and stronger captcha verification. Thanks to Harry Nguyen for responsibly reporting the issue.

= 1.3.69 =
* Stronger sanitization

= 1.3.68 =
* Compatible with the WordPress 7.1 version

= 1.3.67 =
* Compatible with the WordPress 7.0 version

= 1.3.66 =
* fbuilder fix

= 1.3.65 =
* Admin intf corrections

= 1.3.64 =
* Messages list access update

= 1.3.63 =
* New modern Captcha and Email Deliverability Diagnostic 

= 1.3.62 =
* Siteground SG Speed Optimizer compatibility

= 1.3.61 =
* Security improvements

= 1.3.60 =
* Compatible with WP 6.9

= 1.3.59 =
* Prefill option update

= 1.3.58 =
* Cloudflare / Cloud Flare Turnstile and Flow.cl add-ons

= 1.3.57 =
* Cleaned CSS layout settings

= 1.3.56 =
* Referral tracking integrated

= 1.3.55 =
* Compatible with WP 6.8

= 1.3.54 =
* GD Image library not present detection

= 1.3.53 =
* Form builder fixes

= 1.3.52 =
* Old WP compatibility

= 1.3.51 =
* PHP 8.x update

= 1.3.50 =
* Compatible with WP 6.7

= 1.3.49 =
* Compatible with WP 6.6

= 1.3.48 =
* PHP updates

= 1.3.47 =
* Compatible with WP 6.5

= 1.3.46 =
* Tags removed: contact form excel,form to email,form to database,contact form builder,form to csv,form to excel,contact form csv

= 1.3.45 =
* Reports improvements

= 1.3.44 =
* Additional sanitization

= 1.3.43 =
* Additional output escaping

= 1.3.42 =
* Anti-spam improvement

= 1.3.41 =
* Export update

= 1.3.40 =
* Compatible with WP 6.3

= 1.3.39 =
* WP 6.2 update

= 1.3.38 =
* JS updates

= 1.3.37 =
* Captcha update

= 1.3.36 =
* PHP 8 updates

= 1.3.35 =
* Language updates

= 1.3.34 =
* Compatible with WP 6.1

= 1.3.33 =
* Better captcha

= 1.3.32 =
* Feedback panel update

= 1.3.31 =
* Validation fix

= 1.3.30 =
* Misc improvements

= 1.3.29 =
* Accessibility update

= 1.3.28 =
* Compatibility with Elementor
* CSV export improvements

= 1.3.27 =
* Compatible with WordPress 5.9

= 1.3.26 =
* Additional field sanitization

= 1.3.25 =
* Additional field sanitization

= 1.3.24 =
* Interface improvement

= 1.3.23 =
* PHP compatibility update

= 1.3.22 =
* Compatible with WordPress 5.8

= 1.3.21 =
* Database structure update

= 1.3.20 =
* CSS updates

= 1.3.19 =
* Fixed bug when creating new forms

= 1.3.18 =
* Compatible with the WordPress 4.7 version

= 1.3.17 =
* New invisible antispam captcha protection: honeypot, smart scripts, ...

= 1.3.16 =
* Compatible with WordPress 5.6

= 1.3.15 =
* Fix to jQuery deprecated code

= 1.3.14 =
* Compatible with WordPress 5.5

= 1.3.12 =
* Code improvements

= 1.3.11 =
* Fixed captcha conflict

= 1.3.10 =
* Improved form display speed

= 1.3.09 =
* Faster form load speed

= 1.3.08 =
* Insertion block update

= 1.3.07 =
* Fixed conflict with 3rd party optimization plugin

= 1.3.06 =
* Compatible with WordPress 5.4

= 1.3.05 =
* New hooks and improved CSV formatting

= 1.3.04 =
* Interface improvements

= 1.3.03 =
* API improvement

= 1.3.02 =
* Improved antispam rules

= 1.3.01 =
* Fixed bug in global email reports

= 1.2.99 =
* Fixed bug in email subject

= 1.2.98 =
* Fixed email delivery bug

= 1.2.97 =
* Compatibility updates

= 1.2.96 =
* Compatible with WordPress 5.3

= 1.2.95 =
* Code improvements

= 1.2.94 =
* Update to reports

= 1.2.93 =
* Fix to database encoding

= 1.2.92 =
* Code improvements

= 1.2.91 =
* Allowed better email formatting and misc improvements

= 1.2.90 =
* Code improvements

= 1.2.89 =
* Update for compatibility with WordPress 5.2

= 1.2.88 =
* Fixed bug in iconv function

= 1.2.87 =
* Compatible with WordPress 5.2

= 1.2.86 =
* New feature for editing submissions 
* New feature for adding submissions from admin area

= 1.2.85 =
* Fixed conflict with Yoast SEO

= 1.2.84 =
* Fixed conflict with lazy loading feature of Jetpack

= 1.2.83 =
* Fixed data-saving bug

= 1.2.82 =
* Fixed bug in email settings

= 1.2.81 =
* Fixed bug in message deletion

= 1.2.80 =
* Better auto-config and easier publishing process

= 1.2.79 =
* Fixed Gutenberg editor conflict

= 1.2.78 =
* Major interface update and improvements

= 1.2.77 =
* Removed use of CURL

= 1.2.75 =
* Added Elementor integration

= 1.2.74 =
* Fixed bug in form edition

= 1.2.73 =
* Removed empty spaces/line breaks causing script conflicts 

= 1.2.72 =
* New Gutenberg Block

= 1.2.71 =
* Fixes to form builder area

= 1.2.70 =
* Improved error detection

= 1.2.69 =
* Form builder corrections

= 1.2.68 =
* Fixed conflict with loading page plugins

= 1.2.67 =
* Gutenberg compatibility updates

= 1.2.66 =
* Improved security in custom edition area (XSS and CSRF)

= 1.2.65 =
* Fixed conflict with third party plugins

= 1.2.64 =
* Added publishing wizard

= 1.2.63 =
* Improved messages list

= 1.2.62 =
* Improved CSS edition area

= 1.2.61 =
* Interface and stats section improvements

= 1.2.60 =
* Gutenberg integration update

= 1.2.59 =
* Fixed magic quotes issue

= 1.2.58 =
* Fixed conflict with Gutenberg editor

= 1.2.57 =
* Fix to Gutenberg integration

= 1.2.56 =
* New support option

= 1.2.55 =
* Compatible with Gutenberg

= 1.2.54 =
* Interface improvements

= 1.2.53 =
* New activation issue fixed

= 1.2.52 =
* Improved errors detection

= 1.2.51 =
* Fixed bug in multisite installations 

= 1.2.50 =
* Database creation encoding fix 

= 1.2.49 =
* Email reply-to header fix

= 1.2.48 =
* SMTP compatibility issue

= 1.2.47 =
* GDPR updates and small bug fixes

= 1.2.46 =
* Better activation and deactivation process

= 1.2.45 =
* Removed unneeded code blocks

= 1.2.44 =
* Typo/language fixes

= 1.2.43 =
* New admin notices

= 1.2.42 =
* Update to avoid issues with ASP extensions

= 1.2.41 =
* New features for deleting messages (GDPR-related improvements)

= 1.2.40 =
* Fixed captcha reloading issue

= 1.2.39 =
* Fixed form builder issue

= 1.2.38 =
* Fixed conflict with autoptimize plugin

= 1.2.37 =
* Added field for Accept terms / GDPR compliant feature

= 1.2.36 =
* Added indicator of form being edited

= 1.2.34 =
* Removed use of external Google CDN styles

= 1.2.33 =
* Adjustments to make the form GDPR compliant

= 1.2.32 =
* Renamed plugin references to avoid conflicts

= 1.2.31 =
* Admin interface improvements

= 1.2.30 =
* Fixed bug in graphic report

= 1.2.29 =
* Modification to blink option

= 1.2.28 =
* New feature to report the page where the form was submitted

= 1.2.27 =
* Improvements to the submission process to avoid duplicated submissions

= 1.2.26 =
* Feature for disabling email notifications when needed

= 1.2.25 =
* Added CSS and JavaScript customization panel

= 1.2.24 =
* Fixed bug in review panel

= 1.2.23 =
* Admin intf modifications

= 1.2.22 =
* Fixed conflict with 3rd party plugin

= 1.2.21 =
* Fixed layout of graphics in report page

= 1.2.20 =
* Fixed bug in ajax submission process

= 1.2.19 =
* Compatible with WordPress 4.9

= 1.2.18 =
* Filename sanitization improvements

= 1.2.17 =
* Ajax submission features

= 1.2.16 =
* German translation correction

= 1.2.15 =
* Database upgrade code updated

= 1.2.14 =
* Added default value for options

= 1.2.12 =
* Simpler filename sanitization

= 1.2.11 =
* Fixed initialization bug

= 1.2.10 =
* Improved messages list and print option

= 1.2.09 =
* Filename sanitization

= 1.2.08 =
* Validation updates

= 1.2.07 =
* Sanitization of "from" email address

= 1.2.06 =
* Moved plugin website and links to SSL

= 1.2.05 =
* Fixed bug on color selectors for captcha images

= 1.1.99 =
* Accessibility updates

= 1.1.98 =
* Fixed bugs to report graphics
* Improvements to scripts loading

= 1.1.97 =
* Removed use of deprecated mysql_ functions

= 1.1.96 =
* Tested and compatible with WordPress 4.8

= 1.1.95 =
* Fixed bug that caused error while reusing resources

= 1.1.94 =
* Fixes script issue in previous update

= 1.1.93 =
* Added new settings and translation fields

= 1.1.92 =                                                 
* Improved IP address detection to get real user IP address

= 1.1.91 =
* Fixed bug in review box

= 1.1.90 =
* Major code update, multiple code optimization and security improvements

= 1.1.89 =
* Better query sanitization
* Optional feedback option added

= 1.1.88 =
* Fixed XSS vulnerability

= 1.1.87 =
* Fix to the captcha align in the form builder

= 1.1.86 =
* Form builder update to support email type for mobile devices

= 1.1.85 =
* Field validations in dashboard to prevent common email config issues

= 1.1.84 =
* Minified script to improve form speed

= 1.1.83 =
* Included submission ID in CSV file

= 1.1.82 =
* Compatible with WP 4.7.3

= 1.1.81 =
* Help address update

= 1.1.80 =
* Security improvement

= 1.1.79 =
* Visualization update

= 1.1.78 =
* Documentation updates

= 1.1.77 =
* Bug fixed in add contact form feature

= 1.1.76 =
* Validation updates

= 1.1.75 =
* Fixed broken admin button

= 1.1.74 =
* Admin intf update

= 1.1.73 =
* Security improvement

= 1.1.72 =
* DB improvements

= 1.1.71 =
* Fixed typo

= 1.1.70 =
* Fixed intf. bug

= 1.1.69 =
* DB update

= 1.1.68 =
* Instructions update

= 1.1.67 =
* Fixes to filename generation

= 1.1.66 =
* Compatible with WP 4.7

= 1.1.65 =
* Database fix

= 1.1.64 =
* Doc link updated

= 1.1.63 =
* Database improvements

= 1.1.62 =
* Fixed database error on IPv6 networks

= 1.1.61 =
* Improved support tracking

= 1.1.60 =
* Code optimizations

= 1.1.59 =
* French language corrections

= 1.1.58 =
* Fix to visualization bug in Firefox

= 1.1.57 =
* Interface update

= 1.1.56 =
* Roll back to incorrect update

= 1.1.55 =
* More fixes for magic quotes issue

= 1.1.54 =
* Fixed magic quotes issue

= 1.1.53 =
* IP addr database update

= 1.1.52 =
* Modified processing of posted data

= 1.1.51 =
* New customization form

= 1.1.50 =
* Fixed XSS issue. Thank you to Netsparker Ltd (netsparker.com) for the notification.

= 1.1.49 =
* Compatible with WP 4.6

= 1.1.48 =
* Fixed XSS issue (Thank you to Burak Kelebek for the report)

= 1.1.47 =
* Modified admin addr

= 1.1.46 =         
* Fix on email tags

= 1.1.45 =
* Auto-formatting for from email

= 1.1.44 =
* Captcha params update

= 1.1.43 =
* Mail notice removed

= 1.1.42 =
* IP address not included as default to avoid anti-spam issues

= 1.1.41 =
* "From" email address corrected

= 1.1.40 =
* New documentation

= 1.1.39 =
* Removed old versions of Contact Form to Email

= 1.1.38 =
* Removed unneeded tag from public form

= 1.1.37 =
* Using plugins_loaded instead of init

= 1.1.35 =
* Fixed bug in troubleshoot area

= 1.1.34 =
* jQuery deprecated functions replaced

= 1.1.33 =
* Slashes escape fix

= 1.1.32 =
* Compatible with WP 4.5

= 1.1.31 =
* New filter for file uploads

= 1.1.30 =
* Correction to support address

= 1.1.29 =
* Added nonces and security improvements

= 1.1.28 =
* Added demo pages

= 1.1.27 =
* New website & documentation links

= 1.1.26 =
* Updated API URLs

= 1.1.25 =
* Shortcode parameters sanitization

= 1.1.24 =
* Fixed PHP session issues

= 1.1.23 =
* Fixed typos in French translations

= 1.1.22 =
* Message list updates

= 1.1.21 =
* Improved captcha security

= 1.1.20 =
* Fixed CSS errors and the submit button style in the new WP themes

= 1.1.19 =
* Fixed validation tags

= 1.1.18 =
* Removed old styles

= 1.1.17 =
* Optimization. Removed code from old/unused behaviors

= 1.1.16 =
* Fixed captcha issues

= 1.1.15 =
* Fixed insert query

= 1.1.14 =
* Tested and compatible with WordPress 4.4

= 1.1.13 =
* Form validation is now activated from the form builder

= 1.1.12 =
* Updates to admin interface

= 1.1.11 =
* Interface modifications

= 1.1.10 =
* Support new charsets

= 1.1.9 =
* Default settings updated

= 1.1.8 =
* Fixed CSV sample format
* Updated support links

= 1.1.7 =
* Update to the h2-h1 tags in the admin interface
* Fixed bug with the tabs
* Fixed initialization bug in reports
* Fixed typo in Dutch language
* Removed unneeded data from the post process

= 1.1.6 =
* Compatible with the latest WordPress 4.2.3
* Update to messages list.
* Better code for captcha image generation.
* Fixed conflict with zLib library
* Update to the captcha generation to add content-length header

= 1.1.5 =
* Removed use of esc_sql for numeric values
* Fixed XSS vulnerability
* Fixed bug in translation functions.

= 1.1.4 =
* Compatible with the WordPress 4.2.2 version

= 1.1.3 =
* Sanitized parameters used in SQL queries.
* Support for large forms.
* Improved translations.
* Compatible with the latest WordPress 4.2.x version

= 1.1.2 =
* Compatible with the latest WP versions
* Improved translation code, compatible with the latest WP versions
* New translations
* Auto-detection and auto-solution for captcha image issues in servers with problems in the PHP sessions configuration
* Fixed warning that appeared with PHP safe mode restrictions 
* Sanitized GET parameters used in queries

= 1.01 =
* Compatible with the latest WP versions
* New automatic CSV report options
* Added functional form builder
* Improved CSS styles to avoid CSS conflicts
* Fixed conflict of the captcha image with some third party plugins
* Fixed bug in pagination links
* New feature for adding submission number into the emails
* Fixed bug with backslashes on submissions

== Upgrade Notice ==

= 1.3.81 =
Added WordPress 7.0+ AI FAQ Assistant (inline & site-wide floating button with In-Drawer Handoff or Contact Page Redirect), resilient Primary/Fallback model chain, live AI Diagnostics, upgraded Admin AI Reply selector, Privacy Policy Guide sync, and captcha hardening.

= 1.3.80 =
Added WordPress 6.9+ Abilities API & MCP Adapter integration (12 typed abilities, Read-Only default, opt-in PII gate, manage_options enforcement) with a new AI & MCP Integration settings card under Settings & Tools.

= 1.3.79 =
Added full WordPress Privacy & GDPR compliance tools (Policy Guide, Export/Erase Personal Data, auto-retention cleanup, IP anonymization, and Zero-Storage mode), improved cookie handling, and consolidated admin stylesheets.