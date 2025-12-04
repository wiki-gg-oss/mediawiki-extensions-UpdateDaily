# UpdateDaily

UpdateDaily is an extension for MediaWiki that adds a single new behaviour switch, `__UPDATEDAILY__`, which shortens a
page's cache TTL enough to expire at midnight in the wiki's configured local timezone. The TTL reduction applies to both
the parser cache and a CDN cache (if any are configured).

## Configuration
<dl>
<dt><code>$wgUpdateDailyAllowOnlyMainPages</code> (boolean, default: <code>true</code>)</dt>
<dd>
	Determines whether the behavior switch is restricted to the wiki's main page; when set to <code>true</code>,
	<code>__UPDATEDAILY__</code> is a no-op elsewhere. This flag is recommended to be kept enabled on large wikis as the
	risk of widely shortening HTML caches may have a detrimental effect on site performance.
</dd>
</dl>
