# WPSyncSheets Setup Wizard Module

This module implements a separate and isolated setup wizard for first-time installation and onboarding.

## Architecture

- `class-wpsslc-setup-wizard.php`: Register menu page, handles enqueuing scripts/styles, and handles OAuth redirect intercepts.
- `class-wpsslc-setup-wizard-state.php`: State manager using the database options API.
- `class-wpsslc-setup-wizard-ajax.php`: WordPress AJAX actions for all wizard steps.
- `views/`: HTML template files for individual steps.
- `assets/`: Client-side stylesheets and JavaScript files.
