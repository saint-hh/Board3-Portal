# Board3 Portal Example

An example for everyone who wants to extend Board3 Portal 3.3 without changing its files. Everything in here survives updates of the portal.

(Eine deutsche Anleitung steht in LIESMICH.md.)

## What it does

1. **A module of your own:** adds the module "Example" with two settings.
2. **Your own template for an existing module:** replaces the template of the welcome message.

## Try it

1. Copy the folder to `ext/board3/portalexample`
2. ACP → Customise → Manage extensions → enable "Board3 Portal Example"
3. The welcome message has an additional line now
4. ACP → Extensions → Portal → Portal Modules → Add module → "Example"

Please use a test board. Delete the module "Example" in the overview before you disable the extension.

## Make your own extension

Choose your own vendor and extension name, e.g. `acme/myportal`. Only use lower case letters and digits. Replace

| Old | New |
|---|---|
| folder `ext/board3/portalexample` | `ext/acme/myportal` |
| `board3/portalexample` | `acme/myportal` |
| `board3\portalexample` | `acme\myportal` |
| `board3.portalexample` | `acme.myportal` |
| `@board3_portalexample` | `@acme_myportal` |

in all files.

### Only replace a template

You need `composer.json`, `ext.php`, `config/services.yml` (part 2), `event/listener.php` and your template. Copy the original file from `ext/board3/portal/styles/prosilver/template/portal/modules/` and add both names to `TEMPLATES` in `event/listener.php`. `MODULE_IDS` limits this to single modules, e.g. to one of several custom blocks.

After an update of the portal, compare your copy with the new original. Your file still works, but new functions of the module might be missing.

### Only add a module

You need `composer.json`, `ext.php`, `config/services.yml` (part 1), `modules/`, the language files and the templates. The names of the settings have to start with `board3_` and end with the module ID, otherwise the export of the portal does not include them.

Purge the cache after each change of `services.yml`, and for changes of templates unless phpBB recompiles them automatically.

## License

GPL-2.0-only
