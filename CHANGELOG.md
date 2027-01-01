# Changelog

All notable changes to `capell-app/welcome-tour` will be documented in this file.

## Unreleased

- Saving somebody's account leaves their tour as it is unless you move the switch. Before, a tour they had postponed ended, and people who look after one site could not save the account.
- Switching the tour off in the settings also takes the **Getting started** list and the menu item away, for everyone.
- `WelcomeTourCompleted` is sent when somebody finishes the last chapter.
- When a part of the tour is not on the page, the message says so in plain words.
- Getting started stands first on the dashboard until its steps are done or you hide it. It shows only to people who can do at least one of its steps, so an Author sees "Create your first page" and nothing about themes or extensions. This needs a Capell Core that puts the list first; with an earlier one it stays under **Add widget**.
- "Create your first page" is done when you have created a page yourself. It was ticked from the start, because the installer creates pages.
- "Take the tour" leaves the dashboard menu while there are no steps. Before, it only loaded the dashboard again.

### 2026-12-11

- The Welcome tour dashboard now leads with the Getting started checklist.

### 2026-12-09

- Moved the dashboard Restart tour action into the dashboard's More actions menu.

### 2026-11-13

- Corrected the README and admin guide: the tour does not start on its own and ships no default steps, so earlier mentions of default Sites, Pages and Media steps do not apply. Steps are added in the Welcome tour settings.

### 2026-06-04

- Added package-owned `welcome_tour_user_states` persistence for hosts without `users.dismissed_hints`.
- Added per-step progress recording, resume-at-next-step behavior, and a dashboard Restart tour action.
- Added a Remind me later action backed by package-owned snooze state.
- Added a dashboard getting-started checklist widget.
- Added role and first-run targeting for configured steps.
- Added lifecycle events for activation analytics, including snooze.
- Added `WelcomeTourStepContributor` for sibling package step contribution.
- Added contextual page-tour registration, default scoped Sites/Pages/Media steps, and an opt-in Filament trait for resource/page tours beyond the dashboard.
- Allowed configured step copy to be literal text or translation keys.
- Registered configured tour steps at package boot instead of during dashboard render.
- Added anchored default menu and topbar tour steps.
- Removed pre-escaping from configured step descriptions and documented the single plain-text rule.
- Populated manifest actions, capabilities, migration metadata, and marketplace screenshots.

### 2026-06-03

- Rewrote the package and marketplace descriptions around configurable in-product onboarding and per-user welcome flow.
- Replaced the API-version-only health check with diagnostics for the Filament tour plugin, dashboard registration, settings metadata, and per-user dismissal storage.
- Added tests for the health diagnostics and manifest copy expectations.

- Prepared package metadata and documentation for ongoing Capell 0.0.x package work.
