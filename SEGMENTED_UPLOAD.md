# Segmented MCP PDF uploads

Requires local_mcp 1.4.16 or newer for the optional segmented upload mode. Existing
filename/file_base64 calls remain accepted. Use mcp_upload_init, mcp_upload_chunk,
mcp_upload_status and mcp_upload_finalize to upload a PDF privately, then call
superflipbook_create_activity with courseid, sectionnum, name, upload_id and file_sha256.
For appending, initialize with purpose mod_superflipbook:add_pdf and the target cmid,
then call superflipbook_add_pdf with cmid, expected_state_hash, upload_id and file_sha256.

Show the official preview to the user before repeating identical arguments with the
confirmation_token. On lost publication response, consult mcp_upload_status to get
the saved result. Never repeat a create operation with a new upload when publication
is uncertain. A sealed file is copied to a fresh user draft only during confirmed
creation. Appending uses the existing activity lock and preserves reading revision.

The local_mcp File API service scans and verifies file bytes before publication.
