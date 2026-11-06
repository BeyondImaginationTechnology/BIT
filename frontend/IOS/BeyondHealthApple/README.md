# Beyond Health Mobile Apple (v1.0 Build 2)

Beyond Health Mobile is a calendar-first SwiftUI app for mind, body, and family health logging.

## Features (v1.0 Parity)

- **Today Screen**: Family switcher, daily reflection (mood, energy, stress, sleep), water tracker (day & overnight), "Going to Sleep" 25-minute onset tracker, teeth brushing AM/PM logger, guided 4-4-4-4 box breathing timer, personalized guided workouts player, and routine reminders checklist with "all meds taken" confirmation.
- **Specialized Trackers**: Start-of-day vs end-of-day weight logging, AR height measurement sensor, haircut & hair health tracker, and smoke questionnaire (session count, urge scale, trigger context).
- **Calendar Screen**: 30-day matrix view, daily hydration counter, and full category distribution.
- **Insights Screen**: 7-day and 30-day longitudinal trend bars for energy, sleep, and autonomic stress, dynamic category scaling, and habit streaks.
- **Family Profiles & Routine Builder**: Add/edit/remove members, custom daily reminders per person, and full JSON data portability export.
- **Local Persistence**: Saves state to Documents Directory (`beyond_health_data.json`) across app restarts.

## Building

Version: `1.0.0`
Build: `2`

Generate the Xcode project with XcodeGen from this folder if modifying project specifications:

```sh
xcodegen generate
```
