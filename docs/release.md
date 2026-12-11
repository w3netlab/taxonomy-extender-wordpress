# How to publish a release

Publishing to WordPress.org sends the update to real sites. It cannot be taken
back, only replaced by a newer version. GitHub does not publish anything.

All commands are for **PowerShell 7**. Run them one after the other, in the same
window. Nothing is public before step 5.

Replace these values:

| Value | Where it comes from |
| --- | --- |
| `1.3.0` | The version you publish. It is in `taxonomy-extender.php`, in the line `Version:`. |
| `w3netlab` | Your WordPress.org user name. |

The password in step 5 is your **SVN password**. You set it on
<https://profiles.wordpress.org/me/profile/edit/group/3/?screen=svn-password>.
It is not your normal WordPress.org password.

## 1. Get the merged code

```powershell
Set-Location "$HOME\source\repos\taxonomy-extender-wordpress"
```

```powershell
git switch main && git pull
```

In `readme.txt`, check the date in the changelog title, for example
`= 1.3.0 - 2026-12-11 =`. Change and commit it if you publish on another day.

## 2. Build the plugin

```powershell
pwsh -File bin/build.ps1
```

The last lines show the folder and the zip in `dist`. You can install the zip on
a test site first: Plugins > Add New > Upload Plugin.

## 3. Get a copy of the WordPress.org folder

The first time:

```powershell
svn checkout https://plugins.svn.wordpress.org/taxonomy-extender "$HOME\source\svn\taxonomy-extender"
```

Later, only update it:

```powershell
svn update "$HOME\source\svn\taxonomy-extender"
```

## 4. Put the new version in it

Copy the plugin to `trunk`. `/MIR` also removes files that are gone, so check
the paths. `robocopy` shows a summary; exit codes 0 to 7 are fine.

```powershell
robocopy "$HOME\source\repos\taxonomy-extender-wordpress\dist\taxonomy-extender" "$HOME\source\svn\taxonomy-extender\trunk" /MIR /NFL /NDL
```

Copy the pictures and the Live Preview to `assets`:

```powershell
robocopy "$HOME\source\repos\taxonomy-extender-wordpress\.wordpress-org" "$HOME\source\svn\taxonomy-extender\assets" /MIR /NFL /NDL
```

Tell SVN about new and removed files, then make the tag:

```powershell
Set-Location "$HOME\source\svn\taxonomy-extender"
```

```powershell
svn add --force trunk assets
```

```powershell
svn status | Where-Object { $_ -match '^!' } | ForEach-Object { svn delete --force ($_.Substring(8) + '@') }
```

```powershell
svn copy trunk tags/1.3.0
```

Look at the result. Only `trunk`, `assets` and `tags/1.3.0` may be listed, and
no line may start with `?` or `!`:

```powershell
svn status
```

## 5. Publish

**This sends the update to all sites.**

```powershell
svn commit -m "Release 1.3.0" --username w3netlab
```

After some minutes, check <https://wordpress.org/plugins/taxonomy-extender/>:
the version, the changelog and the Live Preview button.

## 6. Mark the version on GitHub

```powershell
Set-Location "$HOME\source\repos\taxonomy-extender-wordpress"
```

```powershell
git tag -a 1.3.0 -m "Taxonomy Extender 1.3.0" && git push origin 1.3.0
```
