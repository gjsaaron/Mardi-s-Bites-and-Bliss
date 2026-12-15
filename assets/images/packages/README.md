# Package (Set) Photos

Drop each set's photos into its own folder. Folder name = package name in lowercase with dashes.

| Package               | Folder                    |
|-----------------------|---------------------------|
| Set A                 | `set-a/`                  |
| Set B                 | `set-b/`                  |
| Set C                 | `set-c/`                  |
| Street Foods          | `street-foods/`           |
| Kakanin Grazing       | `kakanin-grazing/`        |
| Charcuterie Board Set | `charcuterie-board-set/`  |

Rules:
- Name the main photo `hero.jpg` (or .jpeg/.png/.webp). It is the card + detail-page main photo.
- Any other images in the folder (sorted by filename, e.g. `01.jpg`, `02.jpg`) become the gallery thumbnails.
- Until a folder has photos, shared fallback photos are shown.
- New packages added in Admin automatically use `assets/images/packages/<slug>/` (slug = name lowercased, non-alphanumerics -> dashes).
