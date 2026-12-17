# Seer Techne · gregishere.com

## What the site is for

Greg Suehr runs a solo consultancy in Pittsburgh. A good visit ends with someone comfortable enough to write directly to Greg, even if they cannot yet describe a project. Prospects should understand they can bring him a decision before they have a specification. Make his ability to stay involved and do the engineering equally credible.

Prioritize these engagements in the order Greg described.

1. **Technical strategy and governance.** Help owners decide where to invest, evaluate proposals, set priorities, establish responsibility for systems and oversee vendors or teams over time. Show the work of a fractional CIO or CTO without advertising those titles.
2. **Development and team augmentation.** Make room for joining an existing team, taking over a difficult part of an existing codebase or delivering an independent project.
3. **Difficult technical and creative projects.** Show an appetite for messy data, complex state changes and creative direction. Let someone approach with a sketch, a discrepancy or an experience they want to create.

Keep website development discoverable and secondary. Avoid leading with low rates, portfolio building or generic agency promises. Use Seer Techne for the practice and Greg for the person doing the work. Keep the first person singular.

## Voice and editorial judgment

Greg’s own direction is the best test for a draft.

> I'm comfortable being ridiculous, but I'm not performing - I'm trying to make a stranger comfortable enough to engage with me

- Aim for warmth through attention. Ask a question someone can actually answer. Respect the people who built and maintain the current system.
- Keep a plain opening sentence and let the next thought get more specific. Read it aloud. Favor a detail that reveals how Greg thinks over a claim about his qualities.
- The existing headline, “I write software and fix broken things.”, is a useful tonal reference. The next sentence should earn the advisory work. Keep the visitor’s predicament in view.
- Dry humor can arise naturally. Greg specifically rejected “Sometimes I advise against it” and the institutional-knowledge-on-vacation joke. Avoid variations on those punchlines and the repeated coffee jokes.
- Watch for interchangeable copy such as “Built with intention, delivered with care,” template-versus-custom slogans, faux intimacy and conspicuously symmetrical sentences. If any agency could sign it, look for the real situation underneath.
- Demonstrate expertise in ordinary language. An order placed in one month, shipped in another and partially returned makes reporting and state changes tangible. Label illustrative situations as examples. Never present them as client history.

For cadence, read `templates/professional/acknowledgements.html.twig` and `templates/greg/hire-me-create.html.twig`. For background, see `templates/greg/hire-me-develop.html.twig` and `templates/professional/index.html.twig`. Older pages mix Greg’s writing with generated copy, outdated offers and job-search material. Current service pages are edited drafts, not verbatim samples of his voice. Verify new personal claims, project outcomes, fees, deadlines and commitments with Greg before presenting them as facts.

## Interaction and appearance

Greg dislikes generic auto-generated typography and cursive styling. The current direction uses upright Bitter and Public Sans, a dark background and warm gold accents. Avoid decorative italics. Treat the font pairing as an implementation choice open to refinement.

Keep “Write to Greg” reachable without selecting a service. Let visitors read a useful answer immediately and explore options in their own words. Keep the form short, with email and a question relevant to the chosen topic. Preserve a draft and its attribution when the visitor explores other options. Offer clear feedback on sending, success and failure.

When changing this flow, check keyboard operation, focus visibility, reduced motion, readable line lengths, mobile scrolling and links with JavaScript disabled. Check deep links such as `/#fix` and the return path from a service. Confirm that errors preserve the message. The contact guard depends on JavaScript, so working navigation alone does not establish successful delivery.

## Where to work

- `src/Profile/Controller/SeerController.php` handles gregishere.com and gregishere.local. The main paths are `/`, `/consult`, `/build`, `/fix`, `/create`, `/own` and `/contact`.
- `templates/seer/index.html.twig` holds the visitor choices, answers, prompts and selection behavior. Topic keys also connect route names, URL fragments, project filters and form attribution.
- `templates/seer/base.html.twig`, `_page_top.html.twig` and `_service.html.twig` provide the shared structure. Each topic has its own Twig file. The style entry is `assets/styles/seer.scss`, imported by `assets/seer.js`.
- `templates/seer/_contact_form.html.twig` and `_contact_script.html.twig` use shared guard and contact infrastructure. Preserve source handling, including valid inbound `?from=` tags where supported, topic fallbacks and the GregIsHere destination. Inspect current code before changing attribution. Test with synthetic tags.
- Check existing routes and templates before linking older pages. A route can exist while the content is still a placeholder.

## Project pages

Greg is preparing focused **150–250 word** accounts with clear diagrams. Leave space for his material. Avoid speculative case studies, invented results or visible placeholders.

For each story, establish the situation, the decision or difficult detail, Greg’s contribution, and what changed. A diagram should clarify the part a reader would struggle to picture, such as a handoff, state transition or competing definition. Give it a text equivalent and check it on a phone. Confirm that names, screenshots, diagrams and figures are cleared for publication.

The editorial priorities are a consequential decision, a difficult data or state problem, and an imaginative project. These are prompts, not promised projects. Ask for the missing detail that would make an account credible.

Register each published page once in `templates/seer/_projects.html.twig`, with a title, working URL and relevant topic keys from `consult`, `build`, `fix`, `create` and `own`. Verify that it appears on the homepage and matching service pages only. Keep empty sections hidden. Check the live registry before assuming any particular story is still outstanding.
