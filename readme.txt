=== AI Crawl & Citation Report ===
Contributors: mrpritchett
Tags: ai crawler, ai bots, gptbot, claudebot, ai traffic
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

No account needed. See which AI crawlers visit your site, verified by IP, side by side with the ChatGPT and Perplexity traffic AI answers send you.

== Description ==

**Looking for the best WordPress plugin to track AI crawler visits?** AI Crawl & Citation Report is free and GPL-licensed, with no account. It shows each AI bot's crawls next to the visits its AI engine sends you, under Tools → AI Crawl Report. Bot verification against the IP lists AI companies publish is optional: turn it on when you want it.

**Can it tell if ChatGPT or Perplexity cite my site?** It shows the visits they send: people who click through from 12 AI engines, by referrer or `utm_source`. It can't see an answer that names you without a click.

No account, no sign-up and no data sent out: the AI crawler report runs inside your WordPress. It puts AI crawls and AI referrals side by side, and once you turn on bot verification it checks each crawler against the IP ranges its operator publishes, so fakes show as "claimed".

AI companies crawl your site to train models, to build AI search indexes, and to fetch pages live when someone asks a chatbot a question. Only some of that sends anyone back. This plugin shows you the trade on one screen.

= What the AI crawler report shows =

* **AI bot crawls.** Logs crawl requests from GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, Claude-SearchBot, Claude-User, PerplexityBot, Perplexity-User, Google-Agent, Google-GeminiNotebook (and the older Google-NotebookLM name), Applebot, Amazonbot, Amzn-SearchBot, Amzn-User, Meta-WebIndexer, Meta-ExternalAgent, Meta-ExternalFetcher, Bytespider, CCBot, MistralAI-User, MistralAI-Index, MistralAI-Training, DuckAssistBot, cohere-ai, Diffbot, YouBot, AI2Bot and Timpibot.
* **Verified or claimed.** Anyone can put "GPTBot" in a user agent. Once you turn on bot verification (off until you do), hits are checked against the IP ranges OpenAI, Anthropic, Perplexity, Google, Apple, Amazon, Common Crawl, Mistral and DuckDuckGo publish. Forward-confirmed reverse DNS is a fallback for Applebot, Amazonbot and CCBot. Hits that can't be traced to the operator (including every bot whose operator publishes no way to check) are marked "claimed".
* **AI referrals.** Logs people who arrive from ChatGPT, Perplexity, Gemini, Copilot, Claude, Le Chat, Meta AI, DeepSeek, Grok, Duck.ai, You.com and Phind, by referrer or `utm_source` (for example `utm_source=chatgpt.com`).
* **Crawl to referral, per bot.** Two separate counts side by side, for example "ClaudeBot: 6 crawl requests; Claude: 1 referred visit." Visits are counted per engine, not credited to one bot or one crawl.
* **Top pages by crawl requests vs. top pages by referred visits.** What AI reads most next to what people actually click through to.
* **Plain-English suggestions.** Allow, consider blocking, or your call, with the reason for each bot.
* **Optional robots.txt rules.** Tick the bots to disallow, or block every suggested bot with one click. Off by default. Google says Google-Agent and Google-GeminiNotebook generally ignore robots.txt, so the report offers no rule for them.
* **Optional RSL license.** Publish your AI terms at `/license.xml` using the Really Simple Licensing standard and point to it from robots.txt. Off by default.
* **Google-Extended and Applebot-Extended** are robots.txt switches rather than crawlers, so they never appear in the log, but you can still block them here.

The report is under **Tools → AI Crawl Report**. More at [aicrawlreport.com](https://aicrawlreport.com/?utm_source=wordpress.org&utm_medium=plugin-directory&utm_campaign=readme).

= Privacy: nothing is sent off-site =

Everything is stored in one table in your WordPress database and pruned after 90 days (you can choose 7 to 730). Nothing about your site, your visitors or the report is sent anywhere. The plugin makes no outbound requests at all until you turn on bot verification (see External services).

For visitors referred by AI engines the plugin stores only the time, the engine and the page. It stores no IP address, user agent or cookie, and sets nothing in the browser. For bot hits it stores the IP and user agent so the hit can be verified.

== External services ==

The plugin contacts no outside service on activation or by default. Only if you turn on **Bot verification** (a button on the report and a setting under Tools → AI Crawl Report) does it download the IP lists that AI companies publish for their bots, so it can tell their real crawlers from fakes. It downloads them right after you turn it on, then once a day through WP-Cron. Turn the setting off and the downloads stop.

Each download is a plain GET request with the user agent `AI-Crawl-Report/<version>`. It sends nothing about your site, your visitors or the report: no site URL, no IP list, no counts. The services below see only your server's IP address, as with any request.

* **OpenAI** (GPTBot, OAI-SearchBot, ChatGPT-User): `https://openai.com/gptbot.json`, `https://openai.com/searchbot.json`, `https://openai.com/chatgpt-user.json`. [Terms of use](https://openai.com/policies/row-terms-of-use/), [privacy policy](https://openai.com/policies/row-privacy-policy/).
* **Perplexity** (PerplexityBot, Perplexity-User): `https://www.perplexity.com/perplexitybot.json`, `https://www.perplexity.com/perplexity-user.json`. [Terms of service](https://www.perplexity.ai/hub/legal/terms-of-service), [privacy policy](https://www.perplexity.ai/hub/legal/privacy-policy).
* **Anthropic** (ClaudeBot, Claude-SearchBot, Claude-User): `https://claude.com/crawling/bots.json`. [Terms of service](https://www.anthropic.com/legal/consumer-terms), [privacy policy](https://www.anthropic.com/legal/privacy).
* **Common Crawl** (CCBot): `https://index.commoncrawl.org/ccbot.json`. [Terms of use](https://commoncrawl.org/terms-of-use), [privacy policy](https://commoncrawl.org/privacy-policy).
* **Mistral AI** (MistralAI-User, MistralAI-Index): `https://mistral.ai/mistralai-user-ips.json`, `https://mistral.ai/mistralai-index-ips.json`. [Terms of service](https://mistral.ai/terms/), [privacy policy](https://mistral.ai/terms/#privacy-policy).
* **DuckDuckGo** (DuckAssistBot): `https://duckduckgo.com/duckassistbot.json`. [Terms of service](https://duckduckgo.com/terms), [privacy policy](https://duckduckgo.com/privacy).
* **Google** (Google-Agent, Google-GeminiNotebook): `https://developers.google.com/static/crawling/ipranges/user-triggered-agents.json`, `https://developers.google.com/static/crawling/ipranges/user-triggered-fetchers-google.json`. [Terms of service](https://policies.google.com/terms), [privacy policy](https://policies.google.com/privacy).
* **Apple** (Applebot): `https://search.developer.apple.com/applebot.json`. [Terms of use](https://www.apple.com/legal/internet-services/terms/site.html), [privacy policy](https://www.apple.com/legal/privacy/).
* **Amazon** (Amazonbot, Amzn-SearchBot, Amzn-User): `https://developer.amazon.com/amazonbot/ip-addresses/`, `https://developer.amazon.com/amazonbot/searchbot-ip-addresses/`, `https://developer.amazon.com/amazonbot/live-ip-addresses/`. Amazon publishes these lists only as web pages, so the plugin reads the IP list on each page and ignores the rest. [Conditions of use](https://www.amazon.com/gp/help/customer/display.html?nodeId=508088), [privacy notice](https://www.amazon.com/gp/help/customer/display.html?nodeId=468496).

With verification on, the plugin also looks up Applebot, Amazonbot and CCBot IP addresses (reverse, then forward DNS) through your server's own DNS resolver, as their operators recommend.

These are the only outbound requests the plugin makes.

== Installation ==

1. In WordPress, go to **Plugins → Add New**, search for "AI Crawl & Citation Report" and click **Install Now**, then **Activate**. (Or upload the zip under **Plugins → Add New → Upload Plugin**.)
2. Open **Tools → AI Crawl Report**. Crawls and referred visits are logged from the moment you activate; the report fills in as they arrive.
3. Optional: click **Turn on bot verification** so the plugin can tell real AI bots from fakes. It downloads the bots' published IP lists (see External services).
4. Optional: tick bots to disallow in robots.txt, publish an RSL license, or change how long data is kept. Everything is off by default.

== Frequently Asked Questions ==

= Is there a free plugin that tracks ChatGPT and Perplexity traffic? =

Yes, this one. It logs the visits ChatGPT, Perplexity, Gemini, Copilot, Claude and other AI engines send to your site, by referrer or `utm_source`, and shows them per engine under Tools → AI Crawl Report. It's free, needs no account, and the log stays in your own database.

= Can I see which AI crawlers visit my site and whether AI answers cite my pages? =

You can see which AI crawlers visit, which pages they read most, and the visits AI answers send you. A referred visit means an AI answer linked to your page and someone clicked it. Answers that mention or cite you without anyone clicking can't be seen from your site, so they aren't counted, and the plugin doesn't track prompts. Crawler hits show as "claimed" until you turn on bot verification under Tools → AI Crawl Report, which checks them against the IP ranges the AI companies publish.

= Does it send my data anywhere? =

No. The log lives in one table in your own database and is never sent off your site. It makes no outbound requests unless you turn on bot verification; then it downloads the bots' published IP lists once a day, as described under External services, and those send nothing about your site or visitors. The Test it now button on the report loads your own home page from your server, so that request only goes to your own site.

= How do I block AI bots like GPTBot and ClaudeBot? =

Open **Tools → AI Crawl Report**, tick the AI bots you want to disallow (or block every suggested bot with one click), and the plugin adds the rules to the robots.txt WordPress generates. Well-behaved crawlers such as GPTBot, ClaudeBot and PerplexityBot follow robots.txt. The report first shows how much each bot crawls and how much AI traffic its engine sends back, so you can block the ones that only take.

= Does this block bots? =

No. It can add rules to the robots.txt WordPress generates, which well-behaved bots follow. It never blocks requests itself. Bots that ignore robots.txt (and impostors using a real bot's name) won't be stopped.

= I have a robots.txt file on disk. =

A real file replaces the one WordPress generates, so the rules won't appear. The report warns you when this is the case; copy the rules into your file or remove it.

= My site uses a page cache or CDN. =

Requests served from a full-page cache never reach WordPress, so they aren't logged. Counts will be lower than your server logs. To check, press Test it now on the empty report: it loads your home page twice from your server and says whether the visit reached the plugin. If a cache answered, set your cache plugin or host to skip caching for the AI bots' user agents. If your site sits behind a proxy or CDN, the plugin sees the proxy's IP; add the real visitor IP with the `aiccr_client_ip` filter so verification works.

= Why are some bots always "claimed"? =

The checked official documentation for Meta, ByteDance, Cohere and some others provides no supported verification source. MistralAI-Training has no published range list in Mistral's crawler documentation. These hits stay "claimed". Published lists can also be incomplete or temporarily unavailable, so a "claimed" hit is not necessarily an impostor.

= Does a referred visit mean a particular crawl got me cited? =

No. Crawl requests and referred visits are counted separately. A referred visit is a person who clicked through from an AI engine; it's counted once for that engine and shown next to each of the engine's bots (ClaudeBot, Claude-SearchBot and Claude-User all show Claude's total), not credited to one bot or one crawl. AI answers that cite your site without anyone clicking through can't be seen from your site, so they aren't counted.

= Can I add bots or engines? =

Yes, with the `aiccr_bots` and `aiccr_engines` filters.

= Is there a paid version? =

Not yet. A paid tier with specific recommendations for your site and a weekly email digest is planned; the button at the bottom of the report links to the waitlist. This plugin stays free and complete without it. The link tells aicrawlreport.com, through its `utm_source` and `utm_medium` tags, where you got the plugin (for example the WordPress.org directory or a zip upload), which the plugin notes on your site when you activate it. A zip downloaded from aicrawlreport.com also holds a random download ID (in `aiccr-origin.json`, with no name, email or site address), and the link adds it as `aiccr_dl` so a sign-up is counted with the visit the zip was downloaded from. Nothing is sent unless you click it. To hide the button, return an empty string from the `aiccr_waitlist_url` filter.

== Screenshots ==

1. The report: AI crawler requests, AI traffic (referred visits) and crawl requests per referred visit for the chosen period.
2. Crawl to referral per AI bot (GPTBot, ClaudeBot, PerplexityBot and more), with a plain-English suggestion and an optional robots.txt rule for each.
3. Top pages by crawl requests next to top pages by referred visits, and the settings for the RSL license and data retention.

== Changelog ==

= 1.1.1 =
* A new install says where the report is and what happens next, instead of three zeros.
* Test it now: on an empty report, the plugin loads your own home page twice from your server, the way a bot would, and tells you whether the visit reached it or a page cache answered first. Nothing is sent anywhere else.
* Asks once for a review after a few days of real numbers. Don't ask again is one click.

= 1.1.0 =
* Logs Google-Agent and Google-GeminiNotebook (and its older name, Google-NotebookLM), verified against Google's published lists for its own user-triggered fetchers. Google says they generally ignore robots.txt, so the report offers no rule for them.
* Logs Applebot, verified against Apple's published list with reverse DNS as a fallback. Its suggestion points to Applebot-Extended for keeping your pages out of Apple's AI training without leaving Siri and Spotlight.

= 1.0.3 =
* Bot verification is off until you turn it on, so the plugin makes no outbound requests on activation.
* The IP list downloads use the plugin's own user agent, without your site's URL.
* The readme lists every external service with its terms and privacy policy.

= 1.0.2 =
* A zip from aicrawlreport.com holds a random download ID, which the waitlist link carries too. WordPress.org copies have none.

= 1.0.1 =
* The waitlist link says where you got the plugin (for example the WordPress.org directory), noted on your site when you activate it. Nothing is sent unless you click the link.
* Tested with WordPress 7.2.

= 1.0.0 =
* First public release.
* Logs AI bot crawls and verifies them against each operator's published IP ranges (or reverse DNS), marking the rest "claimed".
* Logs visits referred by AI engines by referrer or `utm_source`.
* Report with crawl-to-referral per bot, top pages, plain-English suggestions, optional robots.txt rules and an optional RSL license.
* Waitlist link for the planned paid tier.

= 0.1.0 =
* First version (not published).

== Upgrade Notice ==

= 1.1.1 =
A clearer first run, and a test that shows whether a page cache hides AI bots from the report.

= 1.1.0 =
Adds Google's and Apple's AI fetchers: Google-Agent, Google-GeminiNotebook and Applebot.

= 1.0.3 =
Bot verification now waits for you to turn it on. If you used it before, click Turn on bot verification on the report.

= 1.0.2 =
A copy from aicrawlreport.com notes its download ID for the waitlist link.

= 1.0.1 =
Tested with WordPress 7.2. The waitlist link now says where you got the plugin.

= 1.0.0 =
First public release.
