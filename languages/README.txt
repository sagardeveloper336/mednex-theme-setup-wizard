Translation files for the "mednex-theme-setup-wizard" text domain go here.

mednex-theme-setup-wizard.pot is the base translation template, already
generated from every translatable string in the plugin. Open it with
Poedit (or Loco Translate, etc.), translate it, and save the result as
languages/mednex-theme-setup-wizard-{locale}.po - the matching .mo file
is generated alongside it automatically.

After adding or changing any translatable string in the plugin, keep
this file in sync by regenerating it with WP-CLI from the plugin root:

    wp i18n make-pot . languages/mednex-theme-setup-wizard.pot
