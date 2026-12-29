# Sample WordPress website for a nonprofit

Sample work, not client work. "Evening Shelf" is a made-up organisation, and all people and numbers are invented.

**[Open the live sample](https://playground.wordpress.net/?mode=seamless&blueprint-url=https://raw.githubusercontent.com/ITTECNOLOGIA979/wordpress-nonprofit-sample/main/blueprint.json)**

It starts a fresh WordPress in your browser, which takes about 10 to 20 seconds. You are signed in, so you can also open the editor and try it. Your changes stay in your browser and are gone when you close the page.

![Home page](pictures/home.webp)

## What is in it

- **`event-dates`**, a plugin for events with a first and last day, time, place, link and recap. The day after an event ends, it leaves "Upcoming" and stands under "Past events" with its recap. Visitors can add an event to their calendar, and search engines get the event data.
- **`evening-shelf`**, a block theme with its own design. All pages and sections can be edited in the WordPress editor.
- **`evening-shelf-sample`**, which fills an empty site once with sample pages, events, news and drawings. Leave it out on a real website.
- **`install`**, the same three parts as ZIP files.

## Try the events

1. Open the live sample and choose **Events** in the WordPress menu.
2. Open an upcoming event. Under **Event date and place**, set the first and the last day to yesterday, and write a short recap.
3. Save it and open the events page. The event is now under "Past events", with your recap.

Tested on WordPress 7.2 and PHP 8.3. If a real site uses a page cache, clear it once a day after midnight, so that the lists change on time.

Code: GPL 2.0 or later. Fonts: SIL Open Font License, see `evening-shelf/assets/fonts`.
