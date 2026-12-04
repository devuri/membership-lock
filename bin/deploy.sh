#!/usr/bin/env bash
# Publish an existing WordPress plugin build to WordPress.org SVN.
# Exit 0 on success; nonzero on failure. No interactive prompts.
set +x
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

SLUG="${SLUG:-}"
BUILD_DIR="$PWD/build/$SLUG"
SVN_URL="https://plugins.svn.wordpress.org/$SLUG"
CLEANUP_OLD_TAGS="${CLEANUP_OLD_TAGS:-false}"

# Output helpers. Keep redirected logs readable without terminal escapes.
GREEN=''; YELLOW=''; RED=''; RESET=''
if [[ -t 1 && -z "${NO_COLOR:-}" ]]; then
    GREEN=$'\033[1;32m'
    YELLOW=$'\033[1;33m'
    RED=$'\033[1;31m'
    RESET=$'\033[0m'
fi

step() {
    PHASE="$1"
    printf '\n%s==> %s%s\n' "$YELLOW" "$PHASE" "$RESET"
}

ok() {
    printf '%s[OK]%s %s\n' "$GREEN" "$RESET" "$1"
}

fail() {
    printf '%s[ERROR]%s %s\n' "$RED" "$RESET" "$1" >&2
    exit 1
}

PHASE='Initialization'
SVN_DIR=''
PUBLISHED=false

finish() {
    local status=$?
    if [[ -n "$SVN_DIR" ]]; then
        rm -rf -- "$SVN_DIR"
    fi
    if (( status != 0 )); then
        printf '%s[FAILED]%s %s (exit %s).\n' "$RED" "$RESET" "$PHASE" "$status" >&2
        if [[ "$PUBLISHED" == true ]]; then
            printf 'SVN commit succeeded; check the published release before retrying.\n' >&2
        elif [[ "$PHASE" == 'Publish release' ]]; then
            printf 'Commit outcome is uncertain. Check WordPress.org SVN before retrying.\n' >&2
        else
            printf 'No SVN commit was attempted.\n' >&2
        fi
    fi
}
trap finish EXIT

# All SVN operations are non-interactive and do not cache credentials.
svn_run() {
    svn --non-interactive --no-auth-cache "$@"
}

stable_tag() {
    sed -nE 's/^Stable tag:[[:space:]]*([^[:space:]]+)[[:space:]]*$/\1/Ip' "$1"
}

# WordPress plugin headers are read from the first 8 KiB of a PHP file.
# Accept ordinary comment styles and CRLF line endings without loading PHP.
plugin_header() {
    head -c 8192 -- "$1" | tr '\r' '\n' |
        sed -nE "s|^([[:blank:]]*<\?php)?[[:blank:]/*#@]*$2:[[:blank:]]*(.*)|\\2|Ip" |
        sed -E 's@[[:space:]]*(\*/|\?>).*$@@; s/[[:space:]]+$//'
}

# 1. Preflight ------------------------------------------------------------
step 'Validate build and deployment configuration'

for tool in svn rsync; do
    command -v "$tool" >/dev/null || fail "$tool is not installed."
done

[[ -n "${SVN_USERNAME:-}" ]] || fail 'SVN_USERNAME is missing.'
[[ -n "${SVN_PASSWORD:-}" ]] || fail 'SVN_PASSWORD is missing.'
[[ "$CLEANUP_OLD_TAGS" == true || "$CLEANUP_OLD_TAGS" == false ]] ||
    fail 'CLEANUP_OLD_TAGS must be true or false.'

[[ "$SLUG" =~ ^[a-z0-9][a-z0-9-]*$ ]] ||
    fail 'SLUG must be a valid WordPress.org plugin slug.'
[[ -d "$BUILD_DIR" ]] || fail "Build directory not found: build/$SLUG/. Build the plugin first."
[[ -s "$BUILD_DIR/readme.txt" ]] || fail 'Missing or empty build readme.txt.'

# A WordPress plugin entry point is identified by its Plugin Name header,
# not by its filename, dependencies, or internal directory structure.
PLUGIN_FILES=()
for file in "$BUILD_DIR"/*.php; do
    [[ -f "$file" ]] || continue
    name=$(plugin_header "$file" 'Plugin Name')
    [[ -n "$name" ]] || continue
    PLUGIN_FILES+=("$file")
done

case "${#PLUGIN_FILES[@]}" in
    0) fail 'No root PHP file contains a Plugin Name header.' ;;
    1) PLUGIN_FILE="${PLUGIN_FILES[0]}" ;;
    *) fail 'Multiple root PHP files contain Plugin Name headers. Check the release build.' ;;
esac

VERSION=$(stable_tag "$BUILD_DIR/readme.txt")
HEADER_VERSION=$(plugin_header "$PLUGIN_FILE" 'Version')

[[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || fail 'Invalid Stable tag in build readme.txt.'
[[ "$VERSION" == "$HEADER_VERSION" ]] || fail 'Plugin header and readme versions do not match.'

ok "Build: build/$SLUG/"
ok "Plugin entry point: ${PLUGIN_FILE##*/}"
ok "Release: $VERSION"
printf '  Repository: %s\n  Old tag cleanup: %s\n' "$SVN_URL" "$CLEANUP_OLD_TAGS"

# 2. Checkout -------------------------------------------------------------
step 'Prepare SVN working copy'
SVN_DIR=$(mktemp -d)
svn_run checkout --quiet --ignore-externals --depth immediates "$SVN_URL" "$SVN_DIR"
cd "$SVN_DIR"
svn_run update --quiet --ignore-externals --set-depth infinity trunk
svn_run update --quiet --ignore-externals --set-depth immediates tags

[[ ! -e "tags/$VERSION" ]] || fail "Release $VERSION already exists. Increment the patch version before deploying."
PREVIOUS_VERSION=''
if [[ -f trunk/readme.txt ]]; then
    PREVIOUS_VERSION=$(stable_tag trunk/readme.txt)
fi
printf '  Previous stable tag: %s\n' "${PREVIOUS_VERSION:-none}"
ok 'Working copy ready. Existing release tags will not be overwritten.'

# 3. Synchronize ----------------------------------------------------------
step 'Synchronize packaged files to trunk'
rsync -a --checksum --delete --itemize-changes --exclude='.svn' "$BUILD_DIR/" trunk/

# rsync removes obsolete files from disk; schedule those deletions in SVN.
STATUS=$(svn_run status trunk | LC_ALL=C sort)
REMOVED=()
while IFS= read -r LINE; do
    [[ "${LINE:0:1}" == '!' ]] || continue
    FILE="${LINE:8}"
    for PARENT in "${REMOVED[@]}"; do
        [[ "$FILE" == "$PARENT/"* ]] && continue 2
    done
    svn_run delete --force -- "$FILE@"
    REMOVED+=("$FILE")
done <<< "$STATUS"

svn_run add --force --no-ignore trunk
STATUS=$(svn_run status trunk)
# Refuse ambiguous file/directory replacements, conflicts or missing files.
if grep -Eq '^([!?~C]|......C)' <<< "$STATUS"; then
    fail 'Unresolved SVN working-copy changes. Review the build before retrying.'
fi
ok 'Trunk synchronized.'
printf '  Obsolete file/directory roots removed: %s\n' "${#REMOVED[@]}"

# 4. Release tag and optional cleanup -------------------------------------
step "Create release tag $VERSION"
svn_run copy trunk "tags/$VERSION"
ok "Prepared tags/$VERSION (not yet published)."

step 'Review historical release tags'
CLEANED=0
if [[ "$CLEANUP_OLD_TAGS" == true ]]; then
    [[ "$PREVIOUS_VERSION" =~ ^[0-9]+(\.[0-9]+)+$ ]] &&
        [[ -d "tags/$PREVIOUS_VERSION" && "$PREVIOUS_VERSION" != "$VERSION" ]] ||
        fail 'Cannot safely identify the previous stable release. No tags will be deleted.'

    ORDER=$(printf '%s\n' "$PREVIOUS_VERSION" "$VERSION" | sort -V)
    [[ "$ORDER" == "$PREVIOUS_VERSION"$'\n'"$VERSION" ]] ||
        fail 'Cleanup requires a release newer than the previous stable version.'

    printf '  Keeping release %s and previous stable %s.\n' "$VERSION" "$PREVIOUS_VERSION"
    for DIRECTORY in tags/*/; do
        TAG=$(basename "$DIRECTORY")
        [[ "$TAG" != "$VERSION" && "$TAG" != "$PREVIOUS_VERSION" ]] || continue
        [[ "$TAG" =~ ^[0-9]+(\.[0-9]+)+$ ]] || continue
        ORDER=$(printf '%s\n' "$TAG" "$VERSION" | sort -V)
        [[ "$ORDER" == "$TAG"$'\n'"$VERSION" ]] || continue
        printf '  Schedule removal: %s\n' "$TAG"
        svn_run delete --force -- "tags/$TAG"
        CLEANED=$((CLEANED + 1))
    done
    ok "Old release tags scheduled for removal: $CLEANED"
else
    printf '  [SKIP] Cleanup disabled. All existing tags retained.\n'
fi

# 5. Publish --------------------------------------------------------------
step 'Review changes'
svn_run status trunk tags

step 'Publish release'
# Commit trunk, the new tag and optional deletions as one transaction.
# Read the secret from stdin rather than exposing it in process arguments.
printf '%s\n' "$SVN_PASSWORD" | svn_run commit trunk tags \
    --username "$SVN_USERNAME" --password-from-stdin \
    -m "Release $SLUG $VERSION"
PUBLISHED=true
ok 'SVN commit completed.'

step 'Verify published release'
PUBLISHED_README=$(svn_run cat "$SVN_URL/tags/$VERSION/readme.txt")
PUBLISHED_VERSION=$(stable_tag /dev/stdin <<< "$PUBLISHED_README")
[[ "$PUBLISHED_VERSION" == "$VERSION" ]] || fail 'Published tag version does not match the build.'
ok 'Release tag verified in SVN.'

# 6. Summary --------------------------------------------------------------
printf '\n%sDeployment successful%s\n' "$GREEN" "$RESET"
printf '  Plugin:           %s\n' "$SLUG"
printf '  Version:          %s\n' "$VERSION"
printf '  Previous stable:  %s\n' "${PREVIOUS_VERSION:-none}"
printf '  Tags removed:     %s\n' "$CLEANED"
printf '  Release:          %s/tags/%s/\n' "$SVN_URL" "$VERSION"
printf '  Listing assets:   unchanged\n'

if [[ -n "${GITHUB_STEP_SUMMARY:-}" ]]; then
    {
        printf '## WordPress.org SVN deployment\n\n'
        printf '| Item | Result |\n|---|---|\n'
        printf '| Plugin | %s |\n' "$SLUG"
        printf '| Version | %s |\n' "$VERSION"
        printf '| Previous stable | %s |\n' "${PREVIOUS_VERSION:-none}"
        printf '| Old tag cleanup | %s |\n' "$CLEANUP_OLD_TAGS"
        printf '| Tags removed | %s |\n' "$CLEANED"
        printf '| Release | [%s](%s/tags/%s/) |\n' "$VERSION" "$SVN_URL" "$VERSION"
        printf '| Listing assets | Unchanged |\n'
    } >> "$GITHUB_STEP_SUMMARY"
fi
