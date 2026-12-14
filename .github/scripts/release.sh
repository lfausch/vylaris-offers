#!/usr/bin/env bash
# Gemeinsame Logik der drei Release-Workflows (beta-release, stable-release, beta-bypass).
# Aufruf: release.sh beta|stable|bypass
#
# Eingaben (Umgebungsvariablen, von den Workflows aus den workflow_dispatch-Eingaben gesetzt):
#   INPUT_VERSION  optional, z. B. 3.2.0 oder v3.2.0. Muss APP_VERSION entsprechen.
#   DRY_RUN        "true" = alle Prüfungen, Tests, ZIP und Release-Notes, aber nichts veröffentlichen.
#   CONFIRM        nur bypass: muss exakt BETA-BYPASS lauten.
#   GH_TOKEN       Token für gh (im Workflow: github.token).
#   GITHUB_REPOSITORY  owner/repo.
set -euo pipefail

MODE="${1:-}"
DRY_RUN="${DRY_RUN:-false}"
INPUT_VERSION="${INPUT_VERSION:-}"
CONFIRM="${CONFIRM:-}"

die() { echo "::error::$*"; exit 1; }
note() { echo "::notice::$*"; }

case "$MODE" in
  beta)   SRC=canary; DST=beta; KIND="Beta (Pre-Release)" ;;
  stable) SRC=beta;   DST=main; KIND="Stable" ;;
  bypass) SRC=canary; DST=main; KIND="Stable (Beta-Bypass)" ;;
  *) die "Unbekannter Modus «$MODE» (erwartet: beta, stable oder bypass)." ;;
esac

DRAFT_TAG=""
cleanup() {
  local rc=$?
  if [ "$rc" -ne 0 ] && [ -n "$DRAFT_TAG" ]; then
    if [ "$(gh release view "$DRAFT_TAG" --json isDraft -q .isDraft 2>/dev/null || echo false)" = "true" ]; then
      echo "Räume Entwurf $DRAFT_TAG nach Fehler auf."
      gh release delete "$DRAFT_TAG" --yes >/dev/null 2>&1 || true
    fi
  fi
  exit "$rc"
}
trap cleanup EXIT

project_name() { head -1 README.md | sed -E 's/^# *//; s/ *[–-].*$//'; }
app_version() { grep -oP "define\('APP_VERSION', '\K[^']+" "$1" || true; }
is_semver() { [[ "$1" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; }
tag_exists() { [ -n "$(git ls-remote --tags origin "refs/tags/$1")" ]; }

# --------------------------------------------------------------- Bypass-Sicherung
if [ "$MODE" = "bypass" ] && [ "$CONFIRM" != "BETA-BYPASS" ]; then
  die "Beta-Bypass nicht freigegeben: Eingabe «confirm» muss exakt BETA-BYPASS lauten. Es wurde nichts verändert."
fi

git config user.name "github-actions[bot]"
git config user.email "41898282+github-actions[bot]@users.noreply.github.com"

# --------------------------------------------------------------- Quelle ermitteln
git fetch --quiet --tags --prune origin "+refs/heads/*:refs/remotes/origin/*"
git ls-remote --exit-code --heads origin "$SRC" >/dev/null 2>&1 \
  || die "Quellbranch «$SRC» existiert im Repository nicht."
git checkout --quiet --detach "origin/$SRC"
SHA="$(git rev-parse HEAD)"
SHORT="$(git rev-parse --short=8 HEAD)"
git cat-file -e "$SHA^{commit}" || die "Quellcommit $SHA ist nicht verfügbar."
echo "Quelle: $SRC @ $SHA"

# --------------------------------------------------------------- Version
V_BOOT="$(app_version app/bootstrap.php)"
V_SETUP="$(app_version setup.php)"
[ -n "$V_BOOT" ] || die "APP_VERSION in app/bootstrap.php nicht gefunden."
[ "$V_BOOT" = "$V_SETUP" ] || die "APP_VERSION unterscheidet sich: app/bootstrap.php=$V_BOOT, setup.php=$V_SETUP."
is_semver "$V_BOOT" || die "APP_VERSION «$V_BOOT» ist keine Version der Form x.y.z."
VERSION="$V_BOOT"
if [ -n "$INPUT_VERSION" ]; then
  WANT="${INPUT_VERSION#v}"
  is_semver "$WANT" || die "Eingabe «$INPUT_VERSION» ist keine Version der Form x.y.z (ohne Beta-Zusatz)."
  [ "$WANT" = "$VERSION" ] || die "Eingegebene Version $WANT weicht von APP_VERSION $VERSION im Code ab. Zuerst APP_VERSION und CHANGELOG.md auf $WANT bringen und auf $SRC pushen."
fi
grep -q "^## $VERSION " CHANGELOG.md || die "CHANGELOG.md hat keinen Abschnitt «## $VERSION – Datum»."
STABLE_TAG="v$VERSION"

# Stable-Version darf nirgends schon veröffentlicht sein (gilt für alle drei Wege).
if tag_exists "$STABLE_TAG" || gh release view "$STABLE_TAG" >/dev/null 2>&1; then
  die "Version $VERSION ist bereits als $STABLE_TAG veröffentlicht. Auf canary APP_VERSION erhöhen und CHANGELOG.md ergänzen, dann den Weg erneut durchlaufen. Es wurde nichts verändert."
fi

# --------------------------------------------------------------- Modus-spezifische Prüfungen
TAG="$STABLE_TAG"; PRE=false; BETA_TAG=""
case "$MODE" in
  beta)
    EXISTING="$(git tag --points-at "$SHA" | grep -E "^v$VERSION-beta\.[0-9]+$" || true)"
    if [ -n "$EXISTING" ]; then
      note "Dieser Stand ($SHORT) ist bereits als $(echo "$EXISTING" | head -1) veröffentlicht. Nichts zu tun."
      exit 0
    fi
    LAST="$(git tag -l "v$VERSION-beta.*" | sed -E "s/^v$VERSION-beta\.//" | grep -E '^[0-9]+$' | sort -n | tail -1 || true)"
    N=$(( ${LAST:-0} + 1 ))
    TAG="v$VERSION-beta.$N"
    PRE=true
    tag_exists "$TAG" && die "Tag $TAG existiert bereits."
    TITLE="$(project_name) v$VERSION Beta $N"
    ;;
  stable)
    BETA_TAG="$(git tag --points-at "$SHA" | grep -E '^v[0-9]+\.[0-9]+\.[0-9]+-beta\.[0-9]+$' | sort -V | tail -1 || true)"
    [ -n "$BETA_TAG" ] || die "beta (@ $SHORT) ist kein veröffentlichter Beta-Stand: kein Tag v$VERSION-beta.N auf diesem Commit. Zuerst den Beta-Release ausführen."
    BASE="${BETA_TAG#v}"; BASE="${BASE%%-beta.*}"
    [ "$BASE" = "$VERSION" ] || die "Beta-Tag $BETA_TAG passt nicht zur Version $VERSION im Code."
    gh release view "$BETA_TAG" >/dev/null 2>&1 || die "Zum Beta-Tag $BETA_TAG gibt es kein GitHub-Release."
    TITLE="$(project_name) v$VERSION"
    ;;
  bypass)
    TITLE="$(project_name) v$VERSION"
    ;;
esac

# Zielbranch: nur Fast-Forward, nie Force.
if git ls-remote --exit-code --heads origin "$DST" >/dev/null 2>&1; then
  git merge-base --is-ancestor "origin/$DST" "$SHA" \
    || die "«$DST» ist kein Vorfahre von $SRC @ $SHORT (Verläufe sind auseinandergelaufen). Kein Force-Push: Differenz zuerst in $SRC einarbeiten. Es wurde nichts verändert."
  DST_BEFORE="$(git rev-parse "origin/$DST")"
else
  DST_BEFORE=""
  note "Zielbranch «$DST» existiert noch nicht und wird aus $SRC @ $SHORT angelegt."
fi

# --------------------------------------------------------------- Qualitätsprüfung
echo "PHP-Syntaxprüfung ..."
while IFS= read -r f; do php -l "$f" >/dev/null || die "Syntaxfehler in $f"; done < <(find . -name '*.php' -not -path './.git/*' | sort)
echo "Tests ..."
php tests/run.php | tee /tmp/test-output.txt | tail -3
if grep -Eq '[1-9][0-9]* fehlgeschlagen' /tmp/test-output.txt; then die "Tests fehlgeschlagen. Release abgebrochen."; fi

# --------------------------------------------------------------- ZIP und Release-Notizen
rm -rf dist; mkdir -p dist/offerten
git archive "$SHA" --prefix=offerten/ | tar -x -C dist
(cd dist && zip -qr vylarisoffers.zip offerten && sha256sum vylarisoffers.zip > vylarisoffers.zip.sha256 && rm -rf offerten)

# Basis für «Änderungen seit»: letztes entsprechendes Release, das im Verlauf liegt.
PREV=""
while IFS= read -r t; do
  [ "$t" = "$TAG" ] && continue
  if [ "$MODE" != "beta" ] && [[ "$t" == *-* ]]; then continue; fi
  if git merge-base --is-ancestor "$t" "$SHA" 2>/dev/null; then PREV="$t"; break; fi
done < <(git tag -l 'v[0-9]*' | sort -rV)

{
  if [ "$MODE" = "bypass" ]; then
    echo "> **Beta-Bypass:** Dieser Release stammt direkt aus \`canary\`. Die Beta-Stufe wurde übersprungen."
    echo
  fi
  echo "| | |"; echo "|---|---|"
  echo "| Release-Version | $VERSION |"
  echo "| Release-Typ | $KIND |"
  echo "| Quellbranch | \`$SRC\` |"
  echo "| Zielbranch | \`$DST\` |"
  echo "| Quellcommit | \`$SHA\` |"
  echo "| Release-Tag | \`$TAG\` |"
  [ -n "$BETA_TAG" ] && echo "| Beta-Stand | \`$BETA_TAG\` |"
  echo
  echo "## Änderungen in $VERSION"
  echo
  awk -v v="$VERSION" '$0 ~ "^## "v" " {f=1; next} /^## / && f {exit} f' CHANGELOG.md | sed -E 's/^### /### /'
  echo
  RANGE="$SHA"; [ -n "$PREV" ] && RANGE="$PREV..$SHA"
  echo "## Commits seit ${PREV:-Projektbeginn}"
  echo
  git log --no-merges --pretty='- %s (`%h`)' "$RANGE" | head -100
  BREAKING="$(git log --no-merges --pretty='%s%n%b' "$RANGE" | grep -i 'breaking' || true)"
  if [ -n "$BREAKING" ]; then
    echo; echo "## Breaking Changes"; echo
    echo "$BREAKING" | sed 's/^/- /'
  fi
} > dist/notes.md
test -s dist/notes.md || die "Release-Notizen sind leer."

SUMMARY="${GITHUB_STEP_SUMMARY:-/dev/null}"
{
  echo "### $TITLE"
  echo "- Modus: **$MODE**$([ "$DRY_RUN" = "true" ] && echo " (Testlauf, nichts veröffentlicht)")"
  echo "- Quelle → Ziel: \`$SRC\` → \`$DST\` (\`$SHORT\`)"
  echo "- Tag: \`$TAG\` · Pre-Release: $PRE"
  [ -n "$PREV" ] && echo "- Änderungen seit: \`$PREV\`"
} >> "$SUMMARY"

if [ "$DRY_RUN" = "true" ]; then
  echo "TESTLAUF: Es wird nichts veröffentlicht. Vorgesehen: $TITLE, Tag $TAG, $SRC -> $DST @ $SHA"
  echo "----- Release-Notizen -----"; cat dist/notes.md
  exit 0
fi

# --------------------------------------------------------------- Veröffentlichen
# 1. Release als Entwurf mit Dateien anlegen (noch kein Tag, noch keine Branch-Änderung).
FLAGS=(--draft --target "$SHA" --title "$TITLE" --notes-file dist/notes.md)
if [ "$PRE" = "true" ]; then FLAGS+=(--prerelease --latest=false); else FLAGS+=(--latest); fi
gh release create "$TAG" dist/vylarisoffers.zip dist/vylarisoffers.zip.sha256 "${FLAGS[@]}"
DRAFT_TAG="$TAG"

# 2. Zielbranch per Fast-Forward auf den Quellcommit setzen (kein Force).
if [ "$DST_BEFORE" != "$SHA" ]; then
  git push origin "$SHA:refs/heads/$DST"
fi

# 3. Entwurf veröffentlichen (legt den Tag auf dem Quellcommit an).
gh release edit "$TAG" --draft=false
DRAFT_TAG=""

# --------------------------------------------------------------- Bestätigung
git fetch --quiet --tags origin "+refs/heads/$DST:refs/remotes/origin/$DST"
[ "$(git rev-parse "origin/$DST")" = "$SHA" ] || die "Kontrolle fehlgeschlagen: $DST zeigt nicht auf $SHA."
TAGSHA="$(git ls-remote origin "refs/tags/$TAG^{}" "refs/tags/$TAG" | awk 'END{print $1}')"
[ "$TAGSHA" = "$SHA" ] || die "Kontrolle fehlgeschlagen: Tag $TAG zeigt nicht auf $SHA (ist $TAGSHA)."
[ "$(gh release view "$TAG" --json isDraft,isPrerelease -q '(.isDraft|tostring)+" "+(.isPrerelease|tostring)')" = "false $PRE" ] \
  || die "Kontrolle fehlgeschlagen: Release $TAG hat nicht den erwarteten Status (Pre-Release=$PRE)."
echo "Veröffentlicht: $TITLE (Tag $TAG, $DST = $SHORT)"
echo "- Veröffentlicht und geprüft: Tag \`$TAG\`, \`$DST\` = \`$SHORT\`" >> "$SUMMARY"
