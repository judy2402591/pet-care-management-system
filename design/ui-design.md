# User interface design

- The layout (header, menu, footer) is rendered by PHP views in `app/Views`; page content is rendered in the browser by `js/views.js` from JSON.
- **Dynamic menu:** built from the self-referencing `menu_items` table for the signed-in role. Groups ("My care", "Administration") open as drop-downs on desktop and expand inline on mobile; the active page is marked with `aria-current="page"` and its group is highlighted.
- Pet owners see pets, appointments and records; administrators see the administration group; both see Home and Messages.
- Forms use labels, required fields and length limits (HTML5 validation) plus date checks in `js/forms.js`; the server validates again and returns the message shown in a toast or inline.
- Pets (owners) and care records (administrators) can be added, edited and deleted from the same form.
- Messaging uses a subject/body form and conversation history.
