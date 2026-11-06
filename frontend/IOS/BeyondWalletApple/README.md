# Beyond Pay Wallet Apple

Native SwiftUI iOS application for Beyond Pay Wallet.

## Features

- **Beyond Bits (bit$)**: Real-time reward balance and lifetime earned/spent sync with Beyond ID.
- **USD/CAD Conversion**: Real-time USD and CAD estimates with live indicative rates.
- **Gate-Free Market Surface**: Stock and crypto prices, watchlist, and top movers accessible without requiring sign-in.
- **Educational Micro-Investing**: Weekly $5–$10 learning-sized idea cards framed strictly for education.
- **Beyond ID Authentication**: Secure OAuth / PKCE session with Keychain token management (`beyondpay://auth` callback scheme).
- **Crypto Watch**: Watch-only balance tracking for BTC, ETH, and SOL public addresses with backend sync.
- **Beyond Cash**: Mirror CAD/USD cash balances with two-ledger protection separating reward bits from provider money.
- **Beyond Card**: Marqeta-powered sandbox cardholder enrollment, test card issuance, and status synchronization.

The app intentionally keeps bit$ Rewards, Beyond Cash, Beyond Card, and crypto watch-only data strictly separated to adhere to platform and regulatory boundaries.

## Architecture

- **`BeyondPayAuth.swift`**: Handles `ASWebAuthenticationSession` with PKCE (`code_challenge` / `code_verifier`), Keychain storage, and automatic token refresh.
- **`WalletStore.swift`**: Observable state store managing data loading from `https://beyondimagination.co.technology/beyond-id/api/wallet.php`, mutation endpoints, and offline fallbacks.
- **`Models.swift`**: Domain and API response models (`RewardWallet`, `CashAccount`, `WalletTransaction`, `CryptoWatchAccount`, `MarketAsset`, `CardProgram`).

## Build & Test

### XcodeGen
Generate the Xcode project with XcodeGen:

```sh
xcodegen generate --spec frontend/IOS/BeyondWalletApple/project.yml
```

Then open `Beyond Pay Mobile.xcodeproj` in Xcode.

### CI/CD Pipeline
Configured in `codemagic.yaml` under workflow `ios-beyond-pay-mobile-testflight`:
- Scheme: `BeyondPayMobile-iOS`
- Bundle ID: `technology.co.beyondimagination.beyondpaymobile`
- Automated TestFlight beta deployment for `Internal Testers`.
