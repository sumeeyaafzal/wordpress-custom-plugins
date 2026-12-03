# Result Checker

A demonstration of a shortcode-based lookup workflow with a custom post type and administrative meta fields.

## Setup

1. Activate the plugin and open **Demo Results > Add New**.
2. Add a fictional title and result (for example, `85/100`), then publish.
3. Copy the generated access code displayed in the Result details box.
4. Add `[bw_result_checker]` to a WordPress page or Elementor Shortcode widget.
5. Submit the code and verify that the result is displayed. Try an incorrect code, then unpublish the record and verify that lookup fails.

Do not store real student data or sensitive information. The random code is a demo lookup key, not a complete authentication or authorization system. Exclude the test lookup page from caching, and do not deploy publicly without a privacy and security review. WordPress nonces mitigate some request forgery scenarios but are not authentication or rate limiting. Deactivation does not delete records.
