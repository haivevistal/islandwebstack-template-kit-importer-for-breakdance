# IslandWebStack Template Kit Importer for Breakdance

A WordPress plugin that imports website template kits (pages, header, footer, 404, styles and menu) as editable Breakdance 3 elements. See [`readme.txt`](islandwebstack-template-kit-importer-for-breakdance/readme.txt) for what it does and which outside services it uses.

It is an independent product by IslandWebStack, not affiliated with, endorsed by or sponsored by Breakdance or Soflyy. License: GPLv2 or later.

- `islandwebstack-template-kit-importer-for-breakdance/` the plugin
- `wordpress-org/assets/` icon and banner of the WordPress.org page

## Release on WordPress.org
Pushing here never changes WordPress.org. The workflow **WordPress.org release** does, and only when started by hand:
1. For a code change, raise the version in the plugin header, `IWSTKI_VERSION` and the readme's Stable tag. A readme or picture fix needs no new version.
2. Run it with **dry-run**: it checks the plugin on a clean WordPress with Plugin Check and lists what would change, without sending anything.
3. Run it with **publish** and type the version. It uses the repository secret `SVN_PASSWORD`.
