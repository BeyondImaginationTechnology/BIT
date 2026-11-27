# Beyond Phone voice setup

Outbound calls use the Telnyx WebRTC SDK in the browser and iOS app. The API creates a short-lived Telnyx token for the authenticated user; API keys and SIP credentials stay on the server.

## Telnyx configuration

Set `telnyx_credential_connection_id` in the protected server configuration to a Telnyx SIP Credential Connection. Configure that connection with an outbound voice profile and authorize the caller IDs used by Beyond Phone. The server API key must be permitted to create telephony credentials and generate their tokens.

Internal extensions and incoming calls are not yet bridged to WebRTC; those controls report that limitation instead of displaying a false connected call.

## Browser bundle

From this directory, run `npm ci` and `npm run build` after changing the browser client or its dependencies. The generated `assets/app.bundle.js` is loaded by `index.php` and must be deployed with the source.
