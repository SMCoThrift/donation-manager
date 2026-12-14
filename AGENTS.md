# Donation Manager

WordPress plugin (`smcothrift/donation-manager`) powering the donation intake form on PickUpMyDonation.com and SMCoThrift's ecosystem. Distributed via Composer from `git@github.com:SMCoThrift/donation-manager.git`.

## Local dev setup

This directory (`localdev-donation-manager`) is the actual development copy — its own git repo, where real commits belong. A sibling plugin folder in the same Bedrock site, `donation-manager`, is the VCS/composer-managed copy pulled from this repo's tagged releases; it's gitignored in the site's own repo and gets overwritten on `composer update`. Never hand-edit `donation-manager` directly — changes there are invisible to git and silently lost.

Paths below are relative to this directory, which sits at `web/app/plugins/localdev-donation-manager` in the Bedrock site: `../../..` is the site's `web/` and `../../../..` its root. The site lives on the Mac Mini, at `~/webdev/bedrock/pickupmydonation.com`.

A custom `localdev-switcher` plugin toggles which of the two is WP-active. Before editing or testing anything, confirm which copy is actually active — it changes independently of this conversation, mid-workflow, whenever the toggle is clicked in wp-admin, and a production database pull resets it (the Bedrock site's `bin/sync.d/post-import.sh` switches back to this copy afterwards):

```bash
cd ../../..   # the Bedrock site's web/
wp plugin list --status=active | grep donation
# or, authoritative, bypasses any wp-cli display staleness:
wp option get active_plugins --format=json | grep donation
```

If testing needs to happen while logged out of wp-admin (session/session-cookie related work) and the toggle can't be clicked in the browser, it can be replicated directly — this is exactly what the plugin's own toggle link does:

```bash
wp option update localdev_switcher_overrides '{"plugins":["donation-manager"],"themes":[]}' --format=json
wp eval '
$active = get_option("active_plugins", []);
$active = array_map(function($p) {
  return $p === "donation-manager/donation-manager.php" ? "localdev-donation-manager/donation-manager.php" : $p;
}, $active);
update_option("active_plugins", $active);
'
```
(Reverse the `array_map` condition, and drop `"donation-manager"` from the overrides array, to switch back to VCS.)

## Item-only partners

An Organization with **Item-Only Partner** on (Organization Options) picks up only its own Donation Options, such as clothing, in a list of orphan zips, without becoming the partner for those zips. Good Steward (clothing, 272 NC/SC orphan zips) was the first, in 5.15.0. The code is `lib/fns/itempartners.php`. Requests go to the Organization's transportation department contact, and donations record the Organization's ID in `_item_partner` (and `_item_partner_only` when its items were all the donation had), which the "Item Partner Requests" Dashboard widget counts.

**Why the zips are a list on the Organization, not Pickup Codes (decided with Michael, 2026-12-14):** Pickup Codes on the Organization's transportation department would make it *the* partner for those zips. They'd stop being orphan zips, and it would show up in the organization picker. Using Pickup Codes means changing every "who serves this zip" lookup to skip item-only partners: `get_organizations()`, `get_priority_organizations()`, the partner portal's code-availability check (`user-dashboard.php`), the REST zip lookup (`api.rest.php`), and the donor report. The list costs about the same as a Pickup Code lookup (about 7 ms warm, against about 10 ms) and runs only for orphaned donations. Revisit this if an item-only partner ever needs thousands of zips: a textarea is clumsy to edit at that size, and the zip reassignment script only works on Pickup Codes.

## Build tooling

There's no JavaScript build. Grunt was dropped in August 2026; what it did is now two Composer scripts:

- `composer readme` regenerates `README.md` from `readme.txt` with `wpreadme2markdown/wp2md` (a `require-dev` package). wp2md is abandoned on Packagist with no replacement, and Michael accepted that: it's build-time only and the format is stable. If it ever breaks, the agreed fallback is a small PHP script for this readme. Since the switch, the Contributors line is a plain name rather than a link to the wordpress.org profile.
- `composer makepot` runs `wp i18n make-pot` (WP-CLI from Homebrew, not a project dependency). Unlike the old Grunt task, it doesn't add missing text-domain arguments to source files: fix any warning by hand.

Both need this clone's own `composer install` first; the Bedrock site's Composer copy doesn't include dev packages. The front-end libraries under `lib/components/vendor/` come from `bower install` (gitignored), which production's deploy script also runs.

`lib/templates/compiled/` isn't tracked (since 5.14.1). `render_template()` compiles each `.hbs` into it whenever the source is newer, on every site. Tracked copies used to leave production's Composer checkout dirty, and the 5.14.0 deploy's `composer install` refused to update the plugin ("has uncommitted changes"). Don't commit compiled templates again.

## Releasing a new version

`main` is protected: every change reaches it through a pull request (0 approvals required, since the maintainer can't approve their own PRs). Don't push to `main` directly, not even the release docs commit. GitHub lets the owner's account bypass the rule, but the point is to keep every change in a PR.

1. **Branch and commit as you go.** Work on a feature branch and land each code change as its own focused commit, so the working tree is clean by release time.
2. **Decide the next version number.** Use semver (`MAJOR.MINOR.PATCH`) based on the changes and the existing tags (`git tag`).
3. **Document the release on the same branch.** Update all three together:
   - `readme.txt`: add a new `= X.Y.Z =` entry at the top of `== Changelog ==` summarizing the changes as a bullet list, **and** bump `Stable tag:` in the file's header to match.
   - `donation-manager.php`: bump `Version:` in the plugin header docblock to match.
   - Run `composer readme` to regenerate `README.md` from `readme.txt` (via `wp2md`).
4. **Commit the documentation update** as a single commit, `Documenting vX.Y.Z`, as the last commit on the branch.
5. **Open the PR and merge it.** Use `git push -u origin <branch>`, then `gh pr create`. Merge after review (in the GitHub UI or with `gh pr merge`).
6. **Tag the merge commit on `main`.** Use a lightweight tag with the plain version number and no `v` prefix. `composer update` in the Bedrock project can't see the release until the tag is pushed:
   ```bash
   git checkout main && git pull
   git tag X.Y.Z && git push origin X.Y.Z
   ```

### After releasing

The Bedrock project pins an exact version. Bump `"smcothrift/donation-manager"` in its `composer.json` to `X.Y.Z`, then pull the release in:

```bash
cd ../../../..   # the Bedrock site root
composer update smcothrift/donation-manager
```

Test it as the actual VCS copy before considering it verified: switch the site to the `donation-manager` (VCS) copy with the `localdev-switcher` toggle in wp-admin, or with the WP-CLI equivalent above, reversed. Then commit `Updating Donation Manager (A.B.C => X.Y.Z)` in the Bedrock repo. Pushing Bedrock `main` deploys to production, so confirm before pushing unless a deploy was asked for.
