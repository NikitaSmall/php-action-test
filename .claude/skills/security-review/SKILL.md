---
name: security-review
description: Perform a security review on changed or specified code
user-invocable: true
---

# Security Review Skill

Perform a thorough security review of code in this PHP/Symfony codebase.

## Scope

Determine what to review based on the argument provided:

- **No argument**: Review files changed in the current git diff (staged + unstaged). If the diff is empty, review the most recent commit.
- **File or directory path**: Review those specific files.
- **Commit range** (e.g., `HEAD~3..HEAD`): Run `git diff <range> --name-only` to get changed files, then review the full diff with `git diff <range>` for context.
- **`pr`** or **`pull-request`**: Determine the base branch (typically `main` or `stable`) and review all changes between it and HEAD. Run `git log <branch>..HEAD --oneline` to list the commits, then `git diff <branch>...HEAD` to get the combined diff. Review every changed file in full.
- **PR number** (e.g., `#123` or `123`): Use `gh pr diff <number>` to fetch the diff and review all changed files.

When reviewing commits or PRs, always read the full current version of each changed file (not just the diff) to understand context — a vulnerability may depend on surrounding code that wasn't changed in the diff.

## Review Checklist

Analyze the code for the following vulnerability categories:

### 1. Injection
- **SQL Injection**: Raw SQL queries without parameterized statements or Doctrine DQL/QueryBuilder misuse
- **Command Injection**: Unsanitized input passed to `exec()`, `shell_exec()`, `system()`, `passthru()`, `proc_open()`, `popen()`
- **LDAP / XPath / Header Injection**: Untrusted data in LDAP queries, XPath expressions, or HTTP headers

### 2. Cross-Site Scripting (XSS)
- Twig templates using `|raw` filter or `{% autoescape false %}` on user-controlled data
- Controller responses that echo unsanitized input (e.g., `new Response($userInput)`)

### 3. Authentication & Session
- Broken authentication flows, missing CSRF token checks on state-changing endpoints
- Session fixation, insecure session configuration
- Hardcoded credentials or secrets

### 4. Access Control
- Missing `@Security` or `@IsGranted` annotations on sensitive controller actions
- Direct object reference without ownership validation (IDOR)
- Privilege escalation paths (e.g., non-admin accessing admin endpoints)

### 5. Data Exposure
- Sensitive data (passwords, tokens, PII) logged or returned in API responses
- Verbose error messages leaking internal details in production
- Missing sensitive data redaction in serialization

### 6. File Operations
- Path traversal via unsanitized filenames in file upload/download
- Unrestricted file types or sizes in uploads
- Insecure temporary file handling

### 7. Deserialization & Type Safety
- Use of `unserialize()` on untrusted data
- Missing type validation on request input (especially `@ParamConverter` and form handling)

### 8. Dependency & Configuration
- Known vulnerable dependencies (check composer.json versions against known CVEs)
- Debug mode or dev tools exposed in production config
- Insecure default configurations

### 9. Cryptography
- Weak hashing algorithms (MD5, SHA1 for passwords)
- Hardcoded encryption keys or IVs
- Insecure random number generation (`rand()`, `mt_rand()` for security-sensitive values)

### 10. Symfony-Specific
- Misconfigured firewalls in `security.yml`
- Public routes that should be behind authentication
- Unsafe use of `$request->get()` without validation
- Missing CORS configuration issues in API endpoints

## Rules
- Focus only on security. Don't comment on style or performance.
- CRITICAL = actively exploitable. Don't overuse this severity.
- Always provide the fix, not just the problem.
- Check for hardcoded secrets, API keys, and credentials in every review.

## Output Format

For each finding, report:

1. **Severity**: Critical / High / Medium / Low / Informational
2. **File & Line**: Exact location
3. **Category**: Which checklist category it falls under
4. **Description**: What the vulnerability is
5. **Evidence**: The specific code snippet
6. **Recommendation**: How to fix it, with a code example when possible

Store the report in the `<repository-root>/reports` folder, with the name `security-review-<commit number>.md`.

### Final Summary

After reviewing all files, provide:
- A count of findings by severity
- The top 3 most critical issues to address first
- An overall security posture assessment (one sentence)

If no issues are found, explicitly state that the reviewed code appears secure against the checked categories.
