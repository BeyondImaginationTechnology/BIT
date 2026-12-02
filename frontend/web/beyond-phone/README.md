# Beyond Phone voice setup

Outbound calls use the Telnyx WebRTC SDK in the browser and iOS app. The API creates a short-lived Telnyx token for the authenticated user; API keys and SIP credentials stay on the server.

## Telnyx configuration

Set `telnyx_credential_connection_id` in the protected server configuration to a Telnyx SIP Credential Connection. Configure that connection with an outbound voice profile and authorize the caller IDs used by Beyond Phone. The server API key must be permitted to create telephony credentials and generate their tokens.

Internal extensions and incoming calls are not yet bridged to WebRTC; those controls report that limitation instead of displaying a false connected call.

Number port eligibility checks and port submissions are not available yet. Beyond Phone does not currently contact carriers, create port requests, or charge a porting fee; do not enter carrier account credentials in the app.

## Browser bundle

`index.php` currently loads `assets/app.js` directly. From this directory, run `node --check assets/app.js` after changing the browser client. `npm run build` generates `assets/app.bundle.js`, which is not currently loaded by the page.
