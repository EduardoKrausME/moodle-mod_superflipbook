# Super Flipbook for Moodle

**Super Flipbook** (`mod_superflipbook`) turns a group of PDFs into a browsable course library. Learners choose a
document from a cover gallery and read it in a page-turning viewer without leaving the Moodle activity. The PDFs remain
in Moodle's own file storage, and generated covers are saved so they do not need to be rendered on every visit.

[Plugin page](https://eduardokraus.com/marketplace-plugins/plugin/mod_superflipbook) · [Source code](https://github.com/EduardoKrausME/moodle-mod_superflipbook) · [Issues](https://github.com/EduardoKrausME/moodle-mod_superflipbook/issues)

## Moodle compatibility

The minimum Moodle version is 3.11 (build 2021051700), including PHP 7.3-compatible plugin code.
The CI matrix includes Moodle 3.11 and 4.0 on PHP 7.4, Moodle 4.5 on PHP 8.1 and Moodle 5.3 on PHP 8.3,
with MariaDB and PostgreSQL. Use the PHP version supported by your Moodle release.

Moodle 3.11 and 4.0 are end-of-life and no longer receive security fixes from Moodle HQ.
The optional MCP integration requires a compatible release of local_mcp; the PDF reader does not depend on it.

## What is available

### PDF gallery and reader

- Add **1 to 30 PDF files** to a single Super Flipbook activity.
- Display the documents as a gallery of cards, with the filename and a cover image.
- Generate missing covers from the **first page** with PDF.js in the browser. Activity managers can save JPEG thumbnails
  to Moodle's private file storage for subsequent readers; learners see locally rendered covers without writing shared
  files. Existing thumbnails are invalidated when the activity's PDFs are updated.
- Open a selected PDF in a modal viewer with a **10 px margin** around the screen, plus a close button and Escape-key
  dismissal.
- Read one page at a time, or switch to a two-page spread on larger screens. Navigate with previous/next, first/last,
  page number, progress slider, and keyboard shortcuts; adjust zoom or enter fullscreen.
- Adapt page presentation to the viewport and respect reduced-motion preferences.
- Display the reader in English or Brazilian Portuguese using Moodle language strings.

### Reading rules and reports

The plugin also includes Moodle-side support for:

- Tracking visited pages and estimated active reading time.
- Requiring a minimum percentage of visited pages, a minimum reading duration, the last page, or specific page numbers.
- An optional explicit acknowledgement statement and its recorded timestamp; recording the IP address is optional.
- Moodle activity completion and gradebook integration based on the configured reading requirements.
- Teacher reports with per-learner activity, page visits, aggregate drop-off indicators, acknowledgement records,
  group/date filters, and CSV export.
- User-scoped bookmark and note **web-service endpoints**, including server-side permission checks.

**Important multi-PDF limitation:** the current progress database schema tracks **one document per activity revision**,
rather than storing independent page counts and progress for each attached PDF. Therefore **only the first PDF in the
gallery is tracked**, and any configured acknowledgement applies to that first document. The other PDFs can be opened
and read, but they do not contribute independent page progress, completion evidence, or reading analytics. The current
reader also does **not** expose the bookmark/note endpoints as visible controls.

If you need verifiable completion rules for every document, create a separate Super Flipbook activity for each tracked
PDF until the database and progress APIs support per-file tracking.

### Browser and hosting requirements

The reader currently loads **PDF.js 4.10.38** and its worker at runtime from **jsDelivr**. Browsers must be able to
reach that CDN, and the Moodle site's Content Security Policy (CSP), network rules, and proxy configuration must permit
the PDF.js module and worker. PDF rendering is not fully self-hosted or offline-ready in this release.

PDF files and thumbnails are served through Moodle's authenticated `pluginfile.php` mechanism. Cover generation runs in the browser. Only users with `mod/superflipbook:manage` may upload a cover through `thumb.php`
(with Moodle session-key validation). Learners render missing covers locally, while previously stored shared thumbnails
are reused without regeneration.

## Using the activity

**For teachers:** Upload the PDFs and set the reading and acknowledgement rules in the activity settings. Moodle stores
the files in the module's `content` area. To inspect learning evidence, open the module report
at `mod/superflipbook/report.php?id=<COURSE_MODULE_ID>` using an account with `mod/superflipbook:viewreports`
permission. The report describes the tracked document, not all PDFs independently.

**For learners:** Open the activity, choose a cover from the gallery, and navigate through the PDF in the reader. On
desktop, use the view-mode control to switch between a single page and a spread; on a narrow screen the reader uses a
single page. Close the popup to return to the gallery.

The plugin defines settings for downloading, printing and watermarks, but **do not assume these settings provide DRM or
prevent document extraction**. The current reader does not fully implement all of those controls, and a user authorized
to view a PDF may still be able to save or capture it. Recorded browser reading time is approximate, not proof of
attention or understanding.

## Known limitations and operational notes

- **One tracked PDF per activity:** adding more PDFs changes the gallery, not the per-file granularity of the existing
  progress tables.
- **Revisions:** changes to an activity create a new progress revision, so previously recorded results do not
  automatically satisfy the revised reading rules.
- **Bookmark interface:** the data APIs are present, but the current modal does not provide bookmark or private-note
  buttons.
- **No DRM guarantees:** downloading, printing, copying, screenshots, and browser-reported reading time cannot be
  treated as security or assessment guarantees.
- **Generated covers:** thumbnails may be regenerated after replacing documents or restoring a backup, because the file
  IDs used in cover filenames may change.
- **Testing:** installation, reader operation, completion, gradebook interaction, backup/restore, and CSP behavior
  should be verified in the target Moodle environment before production deployment. The release is marked beta.

## License and support

The Moodle plugin is distributed under the [GNU GPL v3 or later](LICENSE). The externally loaded PDF.js library has its
own upstream license.

Report reproducible issues in [GitHub Issues](https://github.com/EduardoKrausME/moodle-mod_superflipbook/issues),
including the Moodle and PHP versions, browser, relevant error messages, and whether the affected PDF is the first or a
later item in the gallery.

## Optional Moodle MCP integration

With [local_mcp](https://eduardokrausme.github.io/moodle-local_mcp/) installed and enabled, the plugin automatically exposes the following tools through `classes/mcp/provider.php`:

- **READ** `superflipbook_list_pdfs`: list document filenames, sizes, content hashes, the first tracked PDF and a state hash for concurrency checks. It requires `mod/superflipbook:manage` in the module context.
- **WRITE** `superflipbook_create_activity`: create an activity in a course section with one Base64-encoded PDF. Requires Moodle course activity management and `mod/superflipbook:addinstance`.
- **WRITE** `superflipbook_add_pdf`: append a new PDF to an existing library, with `expected_state_hash` from `superflipbook_list_pdfs`. Requires `mod/superflipbook:manage`.

Both WRITE operations require the standard local_mcp preview and one-time confirmation. Send `filename` and `file_base64` containing only PDF content (or a `data:application/pdf;base64,` URI). The decoded PDF must be at most 40 MiB, have a safe `.pdf` filename and start with a PDF header. Content is never fetched from a remote URL. The existing Moodle filemanager limit of 30 PDFs still applies.

The append operation is deliberately non-destructive: it never replaces a PDF, changes the first file, deletes thumbnails or increments the first document's reading revision. To replace PDFs or change reading requirements, use the native Moodle activity editor. Note that generated PDFs still need to be encoded and passed as tool arguments by the MCP client; attaching a PDF to a chat does not upload it automatically.

The integration is optional and does not declare a hard dependency in `version.php`. When the Moodle plugin is updated, refresh the MCP connector to discover its tools.
