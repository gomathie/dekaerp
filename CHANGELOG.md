<!--
Authoring notes (not shown on the What's New page, which strips HTML comments):
- Write for the people who use DEKA, not for developers. Technical detail
  belongs in docs/change-log.md.
- New entries go under "## Unreleased" (hidden from users). Move them under the
  version heading in the same push that ships them to production, and date it.
- Headings: "# CHANGELOG — vX.Y.Z — YYYY-MM-DD", sections "### Features",
  "### Improvements", "### Fixes". Start a security fix with "[Security]".
-->

## Unreleased

# CHANGELOG — v1.26.4 — 2027-01-02

### Features

- Water factory: "Start water factory" on a company's Modules tab turns the module on, switches the factory on and creates the starter products in one step (Super Admin).
- Water factory: Setup asks the bag's selling price, the material costs and how much film, packing and labels go into a bag, and builds the bag recipe, so the first shift can be recorded straight away.

### Improvements

- Water factory: submitting a shift warns when it used more film than was handed out for it.
- Water factory: a day's opening count includes days that were never closed, with a warning to close days in order, instead of starting at zero.
- Water factory: the gate sale list shows only goods that can be sold at the gate, not services such as freight.
- Water factory: saving a shift now confirms it was saved.
- Changing a company's base currency also moves its empty cash and bank journals to the new currency, so bank reconciliation keeps working.

# CHANGELOG — v1.26.3 — 2027-01-02

### Fixes

- Bank reconciliation no longer fails on a payment recorded before its bank account had payment methods.

# CHANGELOG — v1.26.2 — 2027-01-02

### Fixes

- [Security] Accounts of a deleted company are no longer offered to other companies, and a sale no longer fails because one was picked.
- Water factory: after a shift, the message says the bags are ready to sell when the product has no quality hold.

# CHANGELOG — v1.26.1 — 2027-01-02

### Improvements

- Water factory works without Logistics and Fleet. Loads are recorded at the gate; tracking deliveries by your own trucks is an option you switch on once Logistics is on.
- A shift shows who started it and when.
- Setting up a water factory switches on lots for that company, and the gate set-up starts sachets without a quality hold.

### Fixes

- Inventory settings: switching Lots & serial numbers on works again when lot-tracked products already exist.
- Demo bookings no longer fail in a company with more than one booking approver.

# CHANGELOG — v1.26.0 — 2027-01-01

### Features

- Company page: a preview shows how your invoices will look as you change the branding colour and the details to print.
- Contacts, employees, applicants and departments now keep a history of changes to their main fields.
- A second demo company can be filled: a phone, laptop and accessories shop (VOLTA TECH HUB LTD) with serial numbers, barcodes, retail and wholesale price lists, imports with duty and freight in the stock cost, walk-in sales, repairs, a stock count and a transfer to the shop.
- A third demo company can be filled: a Nairobi advisory firm with client projects, invoiced hours, retainers, employee records and engagement letters.
- The public demo company now also shows a bank statement to reconcile, a monthly maintenance contract with its invoices, vehicle bookings, leave requests and letters on the company letterhead.
- An archived procedure can be restored: open it from Archived in the Library and choose Restore. Readers see it again as it was.
- The mobile app's Home can show the water factory, the gate and trips next to yesterday, and yesterday's sales and cash, to people who may see them on the web.
- The mobile app can now alert your phone: an approval waiting for you, a trip given to you as a driver, a customer invoice paid, and your vehicle booking approved or refused. Tapping the alert opens the record.
- At the gate, picking a customer in the mobile app now lists that customer's drivers, most recent first. Sellers can search drivers too, not only loaders.

### Improvements

- Letters are now part of Procedures. Each company sees only its own letters, and the Letters and Legal and agreements spaces list them. Old Settings links still work.
- While you write or edit a letter, a preview on your company letterhead shows above the editor.
- The mobile app can show the same Overview as the web: the same tabs, figure cards, items that need attention, money in and out and six-month charts.

### Fixes

- Whoever creates an employee now follows the employee record and is told about later messages and changes.
- Journal entries: the account list on each line shows account codes, and you can find an account by typing its code.
- Refusing an applicant who has no email address no longer shows an error page: the refusal is saved, Notify starts off, and you are told when the email could not be sent.
- Barcode screen: each scan now counts one item (or a whole box when you scan its packaging), and Validate waits until something has been counted, so nothing ships unchecked.
- Generating product variants is much faster for products with many sizes and colours.
- Archived products and variants are no longer offered when you add a stock quantity or create a packaging.
- Files added to a record's messages and notes now save correctly on cloud storage, with their real size and type.
- Security: an update to the screen framework closes a critical flaw in paged lists.
- Security: two more library updates close known flaws in email address checks and in sorting lists by related records.
- The screen framework is updated to its latest small release, with its own fixes.
- Security: the remaining library updates close known flaws in spreadsheet imports, printed documents, dates, formatted text and file storage.
- Payments: a payment in your own currency matched to an invoice in another currency now takes off the right amount, at your company's exchange rate for the payment date, instead of counting one for one.
- Task hours add up correctly: moving a timesheet to another task takes its hours off the old one, hours on sub-tasks at every level count on the top task, and changing a task's allocated hours updates its remaining hours and progress at once.
- A new project starts with the task stages To do, In progress and Done, so tasks can be added straight away.
- Create employee on an applicant is offered once the applicant is in the hired stage, and it marks the applicant as hired.
- [Security] Files attached in the activity feed now open only for people who may view the record they belong to, and always download instead of opening in the browser.
- Returns: when goods that were already invoiced come back from a customer, DEKA now offers to open the invoice so you can make a credit note. Nothing is credited until you do.
- Sales: cancelling an order now also cancels its draft invoices, so a cancelled order can no longer be billed by confirming one later. Posted invoices are left as they are; credit them if needed.
- Purchases: changing the quantity on an order line no longer replaces a price agreed with the vendor, and a line already billed keeps its price. Vendor quantity price breaks still apply.
- Projects: a task's Timesheets tab opens again for people with the timesheet rights. A milestone completed from its form now gets its completion date. A project's remaining hours are its allocated hours minus the time logged.
- Recruitment: interviewers chosen on an applicant are saved and told, and the list offers only people of your company.
- Invoices: an invoice no longer fails to open when the customer has an open credit from a journal entry.
- Saved list views: only the person who saved a view can change, replace or delete it.
- Activity feed: only the person an activity is assigned to, the person who scheduled it or someone who may edit the record can mark it done, change or cancel it. Only the author can delete their own note, and the change history can no longer be deleted.
- Quotations and sales orders: people who may only view them no longer see Cancel, Send by email, Lock or Create invoice.
- Tasks: people who may only view tasks can no longer change a task's state or star it from the list.
- Applicants: people who may only view applicants no longer see Create employee, Refuse or the state switch. Refusing with Notify on now asks for the email address first.
- Opening the email verification address no longer shows an error page.
- Bills: confirming a vendor bill whose reference is already on another bill of the same vendor now warns and names that bill, so the same invoice is not paid twice. You can still confirm it.
- Purchase order approval: orders over the approval limit now wait for someone with the new "approve purchase orders" right (the new Purchase Manager role and Company Admins hold it). Before, almost every buyer approved their own orders.
- Sales orders invoiced in two parts now count both invoices, so the order no longer offers to invoice the first part again. A partial credit note now updates the order once it is confirmed.
- Sales order lines sold in another unit (for example Dozens) are now invoiced in that unit at the right amount, and the order shows Fully invoiced.
- Purchase orders: goods returned after they were billed now appear as a credit line on the next bill instead of being charged again.
- Customer invoices are now booked on their invoice date, in that month's reports and with that year's number, not on the day they were typed.
- Product variants made with Generate variants now get the main product's sales and purchase taxes.
- Manufacturing orders for serial-numbered products can be completed again.
- [Security] Accounts and exchange rates of another company are no longer shown or usable in your company, and people who may only view contacts, purchase orders or time off can no longer give portal access, confirm, cancel or bill an order, or approve leave.

# CHANGELOG — v1.25.26 — 2026-12-28

### Improvements

- Background jobs now run every 30 minutes, at the same times, so DEKA can rest between them and costs less to run. Scheduled customer messages may leave up to 30 minutes after their time, GPS positions are recorded every 30 minutes, and a missed vehicle pick-up is marked within 30 minutes.

# CHANGELOG — v1.25.25 — 2026-12-28

### Improvements

- Water factory gate sales: the buyer is usually the driver. A driver sold to with no customer chosen now becomes his own customer, so his sales, invoices and balance show under his name instead of the walk-in customer. Choosing a customer with no driver names that customer as the driver. A sale with nobody named still goes to the walk-in customer.
- Overview: the sales chart loads faster. Its six months are now read at once instead of one month at a time.
- Companies: choose which details print on your invoices, quotations and orders. Under Branding on the company page, tick "Hide on printed documents" for the logo, address, tax ID, phone, email or website. Every filled detail prints unless ticked.
- The company switcher has a search box when you work with many companies.

### Fixes

- A company logo set by support staff while working in another company now appears on that company's invoices and in the companies list.
- The trend arrows on the Overview cards show correctly again.

# CHANGELOG — v1.25.24 — 2026-12-24

### Features

- Procedures: administrators can delete a procedure from its page. One that was never published is deleted for good, with its photos and files. One that was published is archived instead: readers no longer see it and it leaves the library, while its version history is kept.

# CHANGELOG — v1.25.23 — 2026-12-24

### Fixes

- Procedures: a printed procedure no longer leaves a page almost empty before a step with a large photo. The details print on one line, steps print as plain numbered sections, and photos print whole without a grey frame.

# CHANGELOG — v1.25.22 — 2026-12-24

### Features

- Phone app: an invoice now shows its lines (product, quantity, price, taxes and line total), not only the totals.
- Procedures: every company starts with four library spaces - Company rules, Legal and agreements, Letters, and Guides and procedures. Spaces you already have are kept, and a space you delete does not come back.
- Procedures: the library has one menu only. Spaces sit in a bar across the top, so any space opens in one click; its folders show as buttons under it, and the path above the title takes you back up. Needs attention and training sit as cards above the list.
- Share on WhatsApp: invoices, shipment tracking links, letters and procedures have a WhatsApp button that opens WhatsApp with the link ready to send.
- Driver app: deliveries, fuel, problems and trip start or finish keep the time they happened on the phone, even when it was offline.
- Letters: an "Agreements and legal" tab, with its own permission, so contracts and legal notices are seen only by the people given that right. A new "Legal" type sits beside Agreement.
- Letters: upload a Word file (.docx) and it becomes a letter or template on your letterhead, ready to edit and print.
- Letters: the letterhead can be edited line by line (name, tagline, address, phone, email, website, registration numbers, footer, colour, logo position), with a live preview. Invoices are not changed.
- Letters: a clear Print / Download PDF button on each letter.
- Procedures: a "Back to library" button on every procedure, which returns to the library with your search and folder as you left them.

# CHANGELOG — v1.25.21 — 2026-12-23

### Features

- Vehicle bookings: the driver can be changed or removed until the vehicle is picked up, from the bookings list or the phone, which now lists only drivers free for the booking.

# CHANGELOG — v1.25.20 — 2026-12-23

### Features

- Vehicle bookings: when a booking needs a driver, the approver can name one. Only drivers free for the whole booking are offered, and the driver is told (by app notice, or by SMS when the company has its own SMS provider).
- Fleet drivers can be added with just a name and phone; linking an employee or contact is optional.
- Letters: Settings › Letters lets company administrators (and roles given the right) write letters, confirmations, agreements and waybills from saved templates, numbered LTR-260001, and download them as a PDF on the company letterhead.

# CHANGELOG — v1.25.19 — 2026-12-23

### Features

- Drivers on the phone: a driver with a login sees their own trips, starts and finishes them, records a delivery with the receiver's name, photo and signature (or why it failed), adds fuel with the receipt, and reports a problem to the office.

# CHANGELOG — v1.25.18 — 2026-12-23

### Fixes

- Procedures: printing a procedure now prints only the procedure, without the side menu or top bar, and photos are shown whole.

# CHANGELOG — v1.25.17 — 2026-12-23

### Fixes

- Fleet phone app: if a pick-up, return or decision is sent twice after a lost connection, the phone gets the saved result instead of an error, and a photo is never saved twice.

# CHANGELOG — v1.25.16 — 2026-12-23

### Features

- Fleet phone app: book a vehicle from the phone, see your bookings, and pick it up and return it with the odometer, fuel and photos. Managers see the requests and can approve (choosing another free vehicle), refuse, cancel or move them.

### Fixes

- Water factory phone app: a gate sale now shows its invoice number.

# CHANGELOG — v1.25.15 — 2026-12-22

### Features

- Water factory phone app: run a shift from the phone. Open the shift, hand out film rolls and bags, enter each bagger's count and the waste, submit, and count the bags back; the phone shows every figure the office sees.
- Water factory phone app: a manager can undo or edit a difference decision from the phone, as on the web.
- Procedures: import a Google Doc one procedure per file, so each tab saved as its own file becomes its own procedure. Tables in a procedure now show as tables.

# CHANGELOG — v1.25.14 — 2026-12-22

### Fixes

- Water factory: a paid gate sale no longer fails when the bag product invoices delivered quantities. New starter bags invoice ordered quantities, and a product set the other way gets a clear message.
- Water factory phone app: Mobile Money at the gate is taken for a load, so it can always be handed over; the driver search shows each driver's usual customer and lorry.

# CHANGELOG — v1.25.13 — 2026-12-22

### Improvements

- Overview: the All tab shows how much is left to collect, the sales chart for the last six months, and a tidier welcome banner. Module cards stay folded until you ask for every chart and list.

# CHANGELOG — v1.25.12 — 2026-12-22

### Features

- Water factory: a manager can undo or edit a decided difference. The books keep the first entry and add its reverse, and stock goes back the way it was; nothing is deleted.
- DEKA phone app: the gate screens (sales, loading, invoices waiting, gate money, handover, materials, bagger register) now show for the people whose role allows them.

# CHANGELOG — v1.25.11 — 2026-12-22

### Fixes

- Water factory phone app: loaders can open the gate load screen, Mobile Money can be recorded, and money recorded without network keeps the time it was taken.

# CHANGELOG — v1.25.10 — 2026-12-22

### Features

- Manufacturing: a new Business type page asks what your company makes. Choosing sachet water switches the Water factory on with its standard flow, if your plan includes it.

# CHANGELOG — v1.25.9 — 2026-12-21

### Features

- Water factory: decide differences. Under Water factory › Differences the factory manager writes each bag, water or money difference off, or charges a shortage to a person, once and with a reason. Money is booked out of the cash it was recorded into; bags and water are counted to what was found.
- Water factory: closing report. One page shows the day: production, gate sales and loads, money taken and still held, the floor count and its differences. A second report lists each bagger's bags and, for per-bag baggers, what to pay. Both print as PDF.
- Water factory: the phone app can now sell and load at the gate, record and hand over security's money, close the day and decide differences.
- Help: eight new Water factory guide pages for the gate flow.

# CHANGELOG — v1.25.8 — 2026-12-21

### Fixes

- Water factory: the Factory days page opens for the roles that hold it.

# CHANGELOG — v1.25.7 — 2026-12-21

### Features

- Water factory: gate collections. Security records the money he takes at the gate on his phone; a guard without a smartphone phones the office, who records it for him. At handover the office counts it in, and a short count is recorded against the person who held it, never against the customer. A new role, Gate security, can do only that.
- Water factory: close the factory day. Count the finished bags on the floor; DEKA compares the count with yesterday's count plus today's production minus today's loads, and records any gap as a water difference for the manager. Closing never moves stock.

# CHANGELOG — v1.25.6 — 2026-12-21

### Features

- Water factory: load without an invoice. When the office is away, the loader records what went on the vehicle and the bags leave stock once. The load waits under Water factory › Gate loads, the cashier gets a reminder, and Make invoice bills it later without moving stock again.

### Fixes

- Water factory: a double click on Load at a gate sale loads once.

# CHANGELOG — v1.25.5 — 2026-12-21

### Features

- Water factory: gate drivers. DEKA remembers each driver who buys at the gate, with his phone, his usual customer and his last vehicle. Start typing to pick him; picking him fills in his customer. Add a new driver right from the sale. The list is under Water factory › Configuration › Gate drivers.

# CHANGELOG — v1.25.4 — 2026-12-21

### Features

- Water factory: gate sales. The cashier sells bags to any driver at the gate and DEKA makes the invoice and records the payment at once; customers you put on the credit list may load first and pay later. The loader loads against the sale, in one go or in parts, and a vehicle is just its number plate.
- Water factory: a bagger register on each shift. Enter the bags each bagger was given and the unused bags they returned; DEKA works out what they finished and records the shift's production from those lines, with the spoiled bags counted once.
- Water factory: hand out film rolls and outer bags to the floor at the start of a shift and count the unused bags back at the end. DEKA works out how many should come back and puts any shortage on a list for the manager.
- Water factory: keep a list of your baggers under Water factory › Configuration › Baggers, paid per bag or a fixed wage. Removing someone keeps their past shifts; you can bring them back.
- Water factory: choose how your factory works. Under Water factory › Configuration › Settings, pick "Standard" (deliveries by your trucks, every batch released after a quality check) or "Gate sales" (drivers buy and load at the gate), then switch single parts on or off. Nothing is deleted when a part is switched off.

### Fixes

- Mobile app: signing out now works for a read-only sign-in too.

# CHANGELOG — v1.25.3 — 2026-12-20

### Fixes

- Searching for a product, unit or account inside a line of a table works again. On bills of materials, production orders and other forms with line tables the list could say "The options could not be loaded".

# CHANGELOG — v1.25.2 — 2026-12-20

### Fixes

- The API follows the person's role again. It refused every request that needs a permission, so connected apps could sign in but not read or record anything.

# CHANGELOG — v1.25.1 — 2026-12-20

### Fixes

- [Security] Updated components that handle uploads, emails and web requests.
- DEKA uses less of the server: background jobs start only when there is something to do, and pages no longer ask file storage needless questions when they open.
- Installing a module no longer interrupts everyone when the server is short of memory. The Plugins page says so instead.
- Installing a module that builds on modules you already have takes about a minute instead of failing after five.

# CHANGELOG — v1.25.0 — 2026-12-20

### Features

- New Procedures module: write how your company does things, step by step with photos, products, tools, a safety note and commands to copy. Staff find them in the Library by space and folder, read them on screen or printed, and follow them one step at a time on a phone. Changes reach readers only when an editor publishes them.
- Procedures: turn a Google Doc you already have into drafts, with its steps and pictures in place. You see what was found before anything is saved, and nothing is published for you.
- A product's page shows the procedures that use it under "How to set this up".
- Deka AI can answer from your company's own procedures. A company administrator agrees first on the Deka AI settings page, because the procedure text is then sent to the AI service. Without that, Deka AI still shows you links to the procedures that match your question.
- Procedures is available in Arabic, French, Portuguese, Russian, Spanish and Swahili, and Help has guides on following, writing and importing procedures and on training tracks.

### Improvements

- The API sign-in accepts a username as well as an email (send it as `login`), like the sign-in page. Integrations that send `email` keep working.
- Billing: the Subscriptions, Invoices and Payments lists say which company they show, and how to see every company.
- For the coming DEKA mobile app, the API can now tell the app who is signed in, which companies they work in and what each company lets them do.
- The API can show what a customer owes: the total due, the overdue part and the oldest due date, in the company's currency.
- Expenses can be recorded through the API with a photo or PDF of the receipt, with the same checks as the Expenses screen. A phone that sends the same expense twice records it once.
- The API lists manufacturing orders, for example the ones scheduled today, with their product, quantities and state.
- The API gives an invoice's PDF and the accounts a payment can be recorded in.
- The API shows what needs attention and today's sales, cash and money owed, the same figures as the Overview.
- Vehicle bookings, purchase orders and Logistics expenses that wait for approval can be listed and decided through the API, with the same checks as on the web.
- Water factory: batches can be released or held, and a shift submitted, through the API. Sending the same shift twice records it once.
- The API lists and shows a company's published procedures, with their photos and files, for reading on a phone.
- Products can be searched through the API by name, reference or barcode, and found by an exact barcode. Customer invoices can be searched by number or customer name.
- The API says why a water factory batch is on hold, when someone gave a reason.
- A payment sent twice through the API with the same `Idempotency-Key` is recorded once, on invoices, bills, credit notes and refunds.
- Aged receivable and Aged payable show what was still open on the "As of" date you choose. Payments made after that date no longer change the report, and the monthly summary PDF follows the same rule.

### Fixes

- Inventory: a new company's Head office warehouse is now complete from the start, with its receipts, deliveries, locations and manufacturing. Companies added since 9 December are repaired automatically.

# CHANGELOG — v1.24.6 — 2026-12-20

### Fixes

- Inventory: all of a product's stock can be scrapped again. Scrapping the last of it stopped with an error since v1.24.3.

# CHANGELOG — v1.24.5 — 2026-12-19

### Fixes

- Price lists: the currency list now shows only the currencies your company uses.
- A purchase order made through the API can be confirmed: its goods receipt is made in the company's own warehouse. Before, confirming it showed an error.
- Balance Sheet: a loss now lowers equity, so the sheet balances. A sheet for a date in an earlier year counts profit only up to that date.
- Profit & Loss: an expense account with more money back than out, for example after a supplier refund, now lowers your expenses. Before, it was added to them.
- General Ledger: accounts that moved during the period are listed even when they end on zero.
- [Security] Recording a payment through the API needs the same "record payment" permission as the screen, and accepts only your own company's journals and payment methods.
- Aged receivable and payable: each instalment is aged from its own due date.
- Applying a stock count books the difference with the stock on hand at that moment, also when goods moved after you typed the count.
- Invoices, bills, payments, orders and transfers keep the name of a contact that was deleted later, on screen and in print. Deleted customers no longer receive the payment SMS.
- The Difference column on a stock count follows the stock on hand until you apply the count.

# CHANGELOG — v1.24.4 — 2026-12-19

### Fixes

- The invoices list no longer shows the "Not secured" tab, which was always empty.
- The journals that came with DEKA (Customer Invoices, Vendor Bills and others) can be edited and saved again.
- Print & Send now warns you when none of the chosen contacts has an email address, and then sends nothing and leaves a draft invoice as a draft. When it does send, it says who received the email.
- A payment must now say whether money is received or sent before it can be saved or confirmed. Payments made from the Customers and Vendors menus are filed under the right kind of contact.
- Taxes set to "Default" now follow your company's "Tax included" setting. Before, they were always added on top of the price.
- A confirmed invoice keeps the amounts it was confirmed with when a payment is unlinked, it is marked as checked or a credit note is made from it.
- Linking a payment in an invoice's totals now lists only payments and credits of the invoice's own company.
- Reversing a journal entry that had paid an invoice now puts the invoice back to unpaid. Before, it still showed as paid. A reversed journal entry is also now booked the opposite way; before, the reversal repeated the original amounts.
- Opening a credit note works again.
- [Security] Someone who may only view invoices, bills, credit notes, journal entries or payments no longer sees Confirm, Cancel, Reset to draft, Mark as checked, Reverse or Mark as sent on them, and cannot run them. Sending a draft invoice, and linking or unlinking a payment in an invoice's totals, also need the right to edit it.

# CHANGELOG — v1.24.3 — 2026-12-18

### Fixes

- [Security] Manufacturing: someone who may only view manufacturing orders no longer sees, or can use, Confirm, Cancel, Plan, Unplan, Start and Done on an order, or Start, Pause and Done on a work order.
- [Security] Inventory: someone who may only view scraps no longer sees, or can use, Validate on a scrap.
- Inventory: validating a scrap no longer takes stock that is reserved for a delivery; the delivery goes back to waiting instead of staying ready for goods that were scrapped. A scrap can no longer be validated twice by a double click.
- Inventory: two people checking availability at the same moment can no longer both reserve the last units of a product.
- Inventory: validating a delivery that ships more than is on hand now warns first, naming each product, what is shipped and what is on hand. You can still validate; the stock then shows below zero until a count or a receipt corrects it.
- Manufacturing: a work order can no longer be started while the step before it is still waiting; Start stays hidden until the earlier step is finished, and the message names it.
- Sales: changing the customer of a draft or sent quotation now moves its delivery and invoice addresses to the new customer. Choosing a customer or vendor with no payment term of its own no longer empties the term you already picked on quotations, purchase orders, invoices and bills.
- Chatter: the side panel now has a close button, and on a phone the back gesture closes it instead of leaving the page.

# CHANGELOG — v1.24.2 — 2026-12-18

### Fixes

- A company's page opens faster: it looked up the company's administrators five times each time it was shown, and now does it once.

# CHANGELOG — v1.24.1 — 2026-12-18

### Improvements

- A company's page now shows what it pays on the Plan and billing tab: the plan, the amount and how often, the status and the next invoice date. A company with no subscription says where to start one.
- Help has a new Super Admin article, "Plans, Subscriptions and What a Company Pays": where Billing is (the tab beside Settings), how to set a plan's price, how to give a company its subscription, and why the Subscriptions list can look empty.
- The Fleet booking article now says where to switch Fleet on for a company and why the button can be missing.

# CHANGELOG — v1.24.0 — 2026-12-18

### Improvements

- Super Admins have a new Settings → Integrations page for the keys DEKA uses with outside services on behalf of every company. Keys are stored encrypted and are never shown again after saving.
- Settings → Integrations also lists every outside service client companies have connected (email server, SMS, Zoho Books, GPS tracking, route planning), each with the companies using it and whether the connection works. It is a record only: connections are still set up where they were.
- Help has a new Inventory article: how to set up a new warehouse or depot, choose how goods are received and delivered there, resupply it from your other warehouses and add shelves. Deka AI uses it to answer warehouse questions.
- The side menus show a thin scrollbar again, so you can see there is more below. Other scrollbars stay hidden.
- Vehicle bookings list: times read like "18 Dec 2026, 09:00" (no seconds), a long reason wraps under the purpose so the status stays in view, and after you book a vehicle the list opens on My bookings, where your new request is. An empty list now says "No vehicle bookings yet".
- Deka AI no longer shows an error page when a conversation link is opened without a conversation.
- On a phone, the Overview shows its figure cards two per row, so the charts are no longer four screens down. On very small screens (under 360 pixels wide) they stay one per row.

### Features

- Logistics: plan routes with Geoapify, a hosted map service, using only an API key (no map server of your own needed). Choose it under Logistics › Settings › Route planning, paste the key and the vehicle type; the key is checked before it is saved and is never shown again. Plan distances and Suggest stop order then work as with a routing server. A Super Admin can set DEKA's own Geoapify key on Settings → Integrations for companies without a key of their own.
- **Customer price lists.** Pick a customer and the invoice or quotation line opens at that customer's price. You can still type another price. Lists are under Sales or Invoices Configuration, and can be given to a customer on the contact.
- **Water factory workspace.** A company can switch the factory on, record a shift into a held lot, release the lot after QC, load a trip, close collections, and see factory reports. Driver pages remind you that sending again does not record a second sale.

# CHANGELOG — v1.23.0 — 2026-12-16

### Features

- Deka AI answers "who are my top customers this year?", "best selling products last month" or "top suppliers": it shows the top 10 with their totals, for this month, last month, this quarter, this year, last year or the last 12 months. Names are shown to you only; they are never sent to the AI service. Needs the company's permission to share figures, and the Sales or Purchases dashboard.
- Help has a new Fleet section: how to book, pick up and return a company vehicle, and the booking settings for fleet managers. Deka AI uses it to answer booking questions.

# CHANGELOG — v1.22.4 — 2026-12-16

### Features

- Fleet: keep each vehicle's and driver's papers (insurance, roadworthiness,
  permits, licences, medical certificates) with their expiry dates and a
  scan. The Documents list and a card show what has expired or expires soon,
  and the Overview lists them under Needs attention.
- Fleet: choose how many days before expiry a paper counts as "expiring
  soon" (Fleet settings, 30 days by default).
- Fleet: a driving licence entered as a document now updates the driver's
  licence date by itself.
- Fleet: record leases, rentals and insurance paid every month or year on a
  vehicle. With Logistics, each period is added as an expense to approve.
- Fleet: see who drove each vehicle and when, assign a driver now or plan
  one for later. Starting a trip records its driver automatically.
- Fleet: new Fuel log and Services log, with receipts. With Logistics, each
  entry becomes an expense to approve, and fuel bought during a trip is
  linked to that trip.
- Fleet: every vehicle page shows its odometer history from trips, fuel,
  services and bookings, and a reading lower than the last one is refused.
- Logistics: dispatch warns about expired or soon-to-expire vehicle and
  driver papers. A company can choose to refuse the dispatch instead
  (Logistics settings).
- Logistics: a trip shows the fuel bought on it and its CO2.
- Logistics: new Vehicle costs report: fuel, services, contracts,
  subcontracting and other costs per vehicle against revenue, with cost per
  km and CO2.
- Logistics: your customers can be told by email or SMS when a shipment is
  on its way, out for delivery, delivered or could not be delivered, with
  the expected delivery time. Switch it on under Logistics settings. SMS
  uses your company's own SMS provider.
- Logistics: each message carries a private tracking link, and you can
  share one from the shipment with "Share tracking link". The page shows
  the shipment's progress and nothing internal.
- Logistics: create a return shipment from a delivered or failed shipment.
  It takes the route back and stays linked to the original.
- Logistics: shipments now have an incoterm, printed on the waybill.
- Fleet: connect your vehicles' GPS from PILOT (old or new version),
  Wialon or ProTrack365. DEKA checks the connection before it saves your
  settings.
- Fleet: "Sync now" brings in your vehicles from any connected GPS
  platform. Vehicles that disappear from the platform are counted
  and left as they are, and new ones are not bookable until you tick them.
- Fleet: vehicle positions are read every 15 minutes, and Needs attention
  tells booking managers when a vehicle moved without a booking or trip.
- Logistics: a completed trip gets the distance driven from your GPS
  platform when no odometer readings were entered, and the fleet report
  counts it.
- Logistics: create a shipment straight from a stock delivery, or a whole trip
  from several deliveries at once, with a loading dock and the order the
  goods go on the truck. When the shipment is delivered, the stock delivery
  gets a note saying so.
- Logistics: put a trip's stops in the order you want, lock the ones that
  must not move, and type the distance between stops. Companies with their
  own routing server can have distances, arrival times and a shorter stop
  order worked out for them.
- Fleet and Logistics: mark a vehicle type as a trailer, hitch a trailer to a
  trip so its capacity counts, and print a trip manifest listing every
  shipment, package, weight and stop.
- Logistics: rate cards. Set prices per service type, destination zone and
  weight, volume or flat band, with validity dates and a "free over" value.
  On a shipment's charges, "Price from rate card" adds the charge, which you
  can still change.
- Logistics: package types now hold a default size, weight and maximum
  weight. Choosing one fills the cargo line, and a line heavier than the
  package allows is flagged.
- Logistics: print a packing list from a shipment, beside the waybill.
- Fleet: import drivers and vehicles from a spreadsheet (DEKA template,
  ERPNext or Odoo export, CSV or Excel). Rows with a problem are skipped and
  listed.
- Logistics: move open jobs from another system by importing them as
  opening shipments from a spreadsheet.
- Fleet: the Fuel log shows each fill-up's fuel use in litres per 100 km
  since the last fill-up with an odometer reading.
- Logistics: the Vehicle costs report shows each vehicle's fuel use in
  litres per 100 km for the period.
- Fleet: import vehicle and driver papers (insurance, roadworthiness,
  permits, licences, medical certificates) from a spreadsheet, one row per
  paper. Papers already recorded are skipped.

# CHANGELOG — v1.22.3 — 2026-12-15

### Improvements

- **Forecast all products in one click.** On Sales by product, Forecast all products gives every product sold in the last three months its suggested figure for the month you choose. Figures you already set for that month are kept.

# CHANGELOG — v1.22.2 — 2026-12-15

### Improvements

- **The Payments help article matches today's screens.** It now shows Record payment on the invoice, paying several invoices at once, the Payments page, and customer credit, instead of an older draft-and-confirm flow.
- **A guide article on sales forecasts.** Help now explains where to see and set forecasts (Sales › Reporting › Sales by product) and how the suggested figure is worked out, so Deka AI can point you there when you ask about projecting sales.

### Fixes

- **Deka AI's step links open the right page.** A step that names a page now links to that exact page, or to none when the name could mean more than one.

# CHANGELOG — v1.22.1 — 2026-12-15

### Fixes

- **Deka AI gives the full steps and finds every page.** Asked how to do something, Deka AI now reads the whole guide article instead of only its summary, and it finds pages that sit under a menu section, such as Payments under Invoices, instead of saying they are not in your menu.

# CHANGELOG — v1.22.0 — 2026-12-14

### Improvements

- **Clearer user and company screens.** Add user no longer picks a role for you, so a new person is never left on the wrong access by mistake. Resend and Revoke invitation show only while an invitation is waiting. After a module with its own switch (such as Logistics) is given to a company, the confirmation says it still has to be switched on in its Settings. Additional currencies can be found by their code ("USD") and show it beside the name.
- **Calmer dashboards.** On the Overview, the greeting keeps the count of things that need you and the list stays in Needs attention, instead of showing them twice. A company that buys nothing through purchase orders no longer sees an empty Purchases panel. A chart with only one or two sales marks them, so a single sale is not lost on a flat line. The "To invoice" icon is visible in dark mode. Notifications about changes made with nobody signed in name "System" rather than "Someone".
- **Deka AI shows its figures as cards.** When Deka AI answers with your company's figures (overdue invoices, late deliveries, purchases to receive), they now also appear as small cards with a link to the list.
- **Deka AI shows steps, lists and charts.** "How do I" answers come as numbered steps with a link to the right page of your menu. Questions about overdue invoices, late deliveries or purchases to receive also list the oldest ones by name, and you can ask for a chart, for example "how did sales go this year" or "money in by week".
- **Accounting set-up notice.** A company page now says when the company's accounting is not set up, with a button for DEKA staff to set it up.
- **One way to choose a report's period.** Sales, purchase, logistics and stock reports now all use the same period picker as the accounting reports, with quick choices such as this month, last month and this year.
- **Stock count differences first.** On a submitted stock count, the lines show what each difference is worth and are listed with the largest first, with a filter for differences only.
- **Support sign-ins are clear in the Activity log.** When DEKA support signs in as one of your users, the Activity log now says "Support sign-in started" and "Support sign-in ended", with how it ended, and you can filter the log to show only these. Anything changed during that time shows your user and the DEKA support person who made the change, so your employee is never credited with support's work.
- **Find a product by its barcode through the API.** Apps connected to DEKA (a phone app, a point of sale, a website) can look up a scanned code and get the product, whether the code is on the item or on its box.

### Fixes

- **Report PDFs export without a period chosen.** Sales, purchase and logistics reports could not be exported to PDF when no period was picked; they now export.

# CHANGELOG — v1.21.17 — 2026-12-14

### Fixes

- **Invitations in the invitee’s language.** When you invite someone, choose the language of the email (it starts on the language your company already uses). The email, its expiry date and the sign-up page follow it, and the new account starts in that language. The long link at the bottom of the email is now a short “Open your invitation” link.

# CHANGELOG — v1.21.16 — 2026-12-14

### Improvements

- **Deka AI answers even without AI.** When no AI service is available, Deka AI now shows the steps from the guide section that covers your question, or a ready answer written by the DEKA team, instead of only a list of articles. Answers you mark Helpful may be read by the DEKA team to write better answers for everyone.

# CHANGELOG — v1.21.15 — 2026-12-14

### Fixes

- **A company whose subscription needs attention stays read-only everywhere.** Stock counts, product classes, work centres and product attributes could still be changed; they are now locked like everything else until the subscription is settled.

# CHANGELOG — v1.21.14 — 2026-12-14

### Features

- **Book a company vehicle.** Under Fleet › Vehicle bookings, staff choose the dates, the purpose and a reason, and pick from the vehicles that are free for the whole period. The request goes to their manager, or to the fleet keepers, who approve it (and can give another free vehicle), refuse it with a reason, or cancel it. Everyone is told in the app. A vehicle page has "Book this vehicle". Two people can no longer be given the same car at the same time.
- **Pick up and return a booked vehicle.** The driver records the odometer and fuel when taking and returning the car, and can add up to four photos each time. Damage on return is reported to the fleet keepers and, where Maintenance is used, opens a repair request for the vehicle.
- **Fleet on the Overview.** Fleet keepers see booking requests waiting, vehicles out now and late returns on the Overview, with waiting requests and late returns under Needs attention. Fleet figures now count the days and kilometres of booked trips, so a pool car out on a booking no longer looks idle.
- **Unused bookings release the car.** A booking not picked up within an hour of its start (each company can change this) is marked as not used and the vehicle is free again. If a car is not back on time, the driver and the fleet keepers are told. A vehicle's page now lists its bookings and the kilometres driven on each. Booking notices now also arrive by email. Where a company keeps a list of drivers, only a listed driver with a valid licence can book a car to drive themselves. A calendar shows the bookings week by week; fleet keepers can drag a booking to another time. Fleet settings now let each company choose when bookings are approved at once, the longest booking, when an unused booking is released, and whether booking notices are also sent by text message (through its own SMS provider).

### Improvements

- **Choose which vehicles staff may book.** Each vehicle in Fleet has a Bookable switch. Vehicles you add by hand start bookable; vehicles brought in from your GPS platform start switched off, so lorries and other equipment never appear in a pool-car list until a manager switches them on.

# CHANGELOG — v1.21.13 — 2026-12-14

### Improvements

- **Overview charts show each month's figure.** The amount for every month is written under its name, and pointing at a month shows it too. A chart now appears once two months have activity, so a single busy month no longer looks like a sudden spike.

# CHANGELOG — v1.21.12 — 2026-12-13

### Improvements

- **Overview tabs show six months at a glance.** Sales & purchases, Operations and Accounting each have area charts of the last six months: sales, purchases, transfers done, deliveries, and money in and out.

# CHANGELOG — v1.21.11 — 2026-12-13

### Fixes

- [Security] **Unusual requests to the notifications pop-up are refused.** Nothing changes for people using DEKA.

# CHANGELOG — v1.21.10 — 2026-12-13

### Improvements

- **The Accounting tab on the Overview shows two figures.** Bank lines to reconcile now has its own card next to cash at bank, and opens bank reconciliation.

# CHANGELOG — v1.21.9 — 2026-12-13

### Fixes

- **The Operations tab on the Overview opens again.** It showed an error for companies with Recruitment and no applicants yet.

### Improvements

- **The Overview tabs now look like the approved design.** Each tab is a wide button naming its modules. A tab opens on its summary: what needs attention as chips, one card per key figure with its trend, then money in and out beside Invoices & bills. The rest of the tab's charts and lists are one click away under "Show every chart and list", so the page opens faster.

# CHANGELOG — v1.21.8 — 2026-12-13

### Improvements

- **Fewer tabs on the Overview.** After All, the Overview now has three tabs: Sales & purchases, Operations and Accounting. Each tab names the modules inside it and shows their figures together, so you can compare sales with purchases on one page. Sales & purchases opens with the quote-to-order meter and the Invoices & bills summary. Links to the old tabs open the new tab that holds them.

# CHANGELOG — v1.21.7 — 2026-12-13

### Fixes

- [Security] **Security update of the software DEKA is built on.** The admin screens, forms and tables now run on newer, patched versions that close several reported security issues. Nothing changes in how you work.

# CHANGELOG — v1.21.6 — 2026-12-11

### Fixes

- **Confirming a quotation with a delivery date works again.** It stopped with an error when the quotation had a delivery date.
- **A finished stock movement can no longer be deleted.** Deleting it used to change the stock on hand. Make a return or an inventory adjustment instead.
- **Deleting a delivery or receipt that was ready frees its stock.** The goods it had set aside could not be sold until now.
- **The quotation's expiration date can be changed after saving.** It was hidden on the edit page.
- [Security] **The products API accepts only your own company's categories and tags,** and refuses a product without a valid unit instead of failing.

# CHANGELOG — v1.21.5 — 2026-12-11

### Improvements

- **Share an invoice as a link.** On a confirmed customer invoice, Share › Share link makes a link you can send on WhatsApp or by text. The customer opens the invoice and downloads the PDF without signing in. You choose how long the link works (three months unless you change it, at most a year), and Disable all links stops every link of that invoice at once. A cancelled invoice's links stop working by themselves.
- **Vehicles off the road, and fleet figures.** On a vehicle, Off the road records when it is in the workshop or otherwise out of service, and Back in service ends it. Dispatching a trip on a vehicle that is off the road warns you, or is refused if your company chooses that in Logistics settings. A new Fleet utilisation report (Logistics › Reporting) shows for each vehicle the days available and used, distance loaded and empty, load used and deliveries on time, and the Fleet dashboard card shows the same for the last 30 days.

### Fixes

- [Security] **Deleting a company stops its invitations.** An invitation sent to a company that was later deleted no longer opens; invitations already sent to deleted companies stop working too.

# CHANGELOG — v1.21.4 — 2026-12-11

### Improvements

- **Ask DEKA is now called Deka AI.** It stays in the top bar at the top right, and now greets you and offers questions to pick from, or you can type your own.
- **Every customer invoice says where it stands.** At the top: "Overdue by 3 days", "Due in 5 days", "Due today" or "Paid", and one line on what to do next, such as "Payment is overdue. Send a reminder, or record the payment if it has arrived." The "Paid on" date and "Amount due" in the totals now appear in your language.
- **A clearer invoice email.** The email now opens with a summary card: your company, the invoice number, the amount (or the balance still due), the invoice date and the due date. Print & Send has two switches: attach the invoice PDF (on by default) and send yourself a copy.
- **A Reminders menu on each customer invoice.** Next to Send reminder you can now stop automatic reminders for one invoice (and resume them later), and note the date the customer promised to pay. The promised date shows at the top of the invoice, and every change is kept in the invoice's history.
- **A More menu on each customer invoice.** Clone makes a new draft with the same customer and lines, dated today. Make recurring opens a new recurring invoice already filled in from this one. View journal entry (for those who use Accounting) opens the invoice's accounting entry.
- **Send a customer statement with an invoice.** Print & Send can attach a statement of everything the customer still owes your company, with how overdue each amount is.
- **Write off what a customer will not pay.** A company administrator can close the balance left on an invoice, with a reason that stays in the invoice's history. Each company chooses its write-off account (such as bad debts) once on the company page, so every write-off lands in the same place.

# CHANGELOG — v1.21.3 — 2026-12-11

### Improvements

- **A company page on tabs for DEKA staff.** Opening a company now shows its status under the name (active, commercial or test, country and currency, users, setup) and tabs: Overview, Details, Plan and billing, Modules, Users and logins, Money and Branches. The Overview cards say what still needs doing and link straight to it. Modules can be switched on or off from the Modules tab.
- **Direct sale in the Sales menu.** "Direct sale" now sits next to Quotations, Orders and Customers and opens the counter-sale form (walk-in customer, paid now, order and delivery in one save).

### Fixes

- **Creating a test company after picking a plan works again.** Choosing a plan and then switching the account type to Test made Create do nothing. The company is now created as a test account, without a plan.

# CHANGELOG — v1.21.2 — 2026-12-11

### Improvements

- **A shorter Companies list for DEKA staff.** Each company now shows its account (commercial, or the test end date), plan, users and modules on one line, under its name with its country and currency. Tabs find commercial and test companies, and the ones that still need setting up. Email, currency, branches and status stay available from the column picker.
- **A tidier Settings menu.** Only the group of the page you are on starts open, and a "Find a setting" box finds a setting in any group by name.

# CHANGELOG — v1.21.1 — 2026-12-10

### Features

- **Fleet is now its own module.** Vehicles, vehicle types, drivers and GPS tracking moved from Logistics to a new Fleet menu. Nothing to do: every company with Logistics has Fleet, everyone keeps the same access, and old vehicle links still open. GPS settings are now under Fleet › Configuration › Settings.

### Improvements

- **Ask DEKA works without AI too.** When no AI service is set up, the company has used its monthly allowance, or the AI service cannot be reached, Ask DEKA lists the guide articles that best match your question instead of stopping. New Help articles explain where to find Ask DEKA, how to switch it on, and how to run it.
- **Billing plans and subscriptions open beside the list.** View opens a side panel with the same buttons (add a price, activate, cancel and the rest), so you stay on the list.

### Fixes

- **Settings opens Companies again.** For a Super Admin, the Settings link had started opening Billing › Plans, which hid Companies and its tabs (modules, billing, users and logins). Billing now comes after it.
- Ask DEKA and Fleet have their own icons on the Plugins page.

# CHANGELOG — v1.21.0 — 2026-12-10

### Features

- **Ask DEKA: ask how to do something, in your own words.** A new button in the top bar answers questions from the DEKA guide and links to the article it used. A company administrator switches it on under Settings › Ask DEKA, and can also let it answer questions about the company's own figures (overdue invoices, late deliveries, orders waiting for goods). Each person sees only their own questions, and they are deleted after 90 days.

### Fixes

- **Modules outside your plan no longer show up in the menu.** Logistics configuration and Attendance settings now appear only when your company has that module.

# CHANGELOG — v1.20.1 — 2026-12-10

### Fixes

- **Sales and purchase orders now use the new numbers too.** Orders that were still numbered like SO/00019 now continue as SO-260020, like your invoices and other documents.

# CHANGELOG — v1.20.0 — 2026-12-10

### Features

- **Messages to customers are now part of Contacts, for every company.** Send an SMS or an email to one customer or to many, now or at a time you choose. Nothing to install and nothing to switch on: open Contacts and you will find Messages in the menu. SMS still goes through your company's own SMS account; email works straight away.
- **Zoho Books copy, kept up to date.** If you still keep your books in Zoho Books as well, connect it once under Settings › Zoho Books. From then on every invoice you confirm, change, cancel or delete in DEKA, every payment you receive and every expense you record is copied to Zoho by itself, under the same number. Anything Zoho refuses is listed with the reason and a Retry button, and each invoice shows whether it is in Zoho Books.
- **Send a message from the Contacts list.** Tick the contacts you want, choose Send message, and the new message opens with them already filled in.

### Improvements

- **Message settings are simpler.** The on/off switch is gone. The page keeps the line added to every SMS and shows whether your SMS account is ready.
- **Shorter document numbers.** New invoices, bills, payments, expenses, quotations, purchase orders, transfers and every other document are numbered like INV-260412: the letters, the year (26), then the number. Your numbering carries on where it was, so INV-2026-00411 is followed by INV-260412. Documents you already have keep their numbers. If you set up your own numbering under Settings, it stays as you set it.
- **Order numbers: restart each January, or keep counting.** Quotations, sales and purchase orders, transfers, scrap and manufacturing orders start again at 0001 each January (SO-270001). If you would rather keep counting (SO-260412, then SO-270413), choose it under Settings › Sequences › Order numbering. Invoices, bills and payments still start again each year.
- **Profit & Loss shows gross profit.** Cost of goods sold now has its own section under revenue, with Gross Profit below it, then your other expenses and Net Profit. Net Profit is the same as before. If you use no cost of goods sold account, the report looks as it did.
- **Expenses: accounts are grouped.** The account list on a new expense shows Cost of Goods Sold accounts first, then Expenses, so the cost of what you sell is easy to pick.
- **Choose your cost of goods sold account.** On the company page you can pick the account used for goods bought on a bill when the product has none. Leave it empty and DEKA uses the first one in your chart, as before.
- **Overview: money out now counts your expenses.** Expenses paid from a bank, cash or Mobile Money account are added to vendor payments, so "Money out" shows what really left.
- **Overview: a new Expenses panel.** See what you paid out in expenses for the period, how it compares with the period before, and the three accounts that took the most.
- **Overview: cash at bank is easier to read.** Each account shows one amount. The longer line with two amounts is kept only for an account in another currency.

### Fixes

- **Overview amounts are no longer cut off.** Long amounts such as "GHS 18,632.00" now show in full instead of ending in "...".

# CHANGELOG — v1.19.0 — 2026-12-06

### Improvements

- **DEKA now runs entirely on 365 Systems' own code base.** The last of the original supplier's name has been taken out of the program itself. Nothing changes in how you work: your records, history, followers, notifications and saved views carry over as they are.

# CHANGELOG — v1.18.47 — 2026-12-05

### Fixes

- [Security] **Validating or cancelling a receipt, delivery or transfer needs the right to change it.** People who can only view transfers no longer see Validate or Cancel, on the transfer page or on the barcode scanner.
- **Payments that are confirmed or paid can no longer be deleted.** Only a draft payment can be deleted; cancel or reset a payment instead, so an invoice never shows as paid with no payment behind it.
- **Posted journal entries can no longer be deleted.** Reset an entry to draft first.

# CHANGELOG — v1.18.46 — 2026-12-05

### Fixes

- **Invoice numbers stay in order across the new year.** An invoice dated last year but entered in January now takes the next number of last year, instead of starting the numbering again at 1, and this year's numbering carries on where it was.

# CHANGELOG — v1.18.45 — 2026-12-05

### Features

- **Messages to your customers.** Send greetings, notices or news by SMS and email to one customer, a tag, chosen customers or everyone, now or at a set time. Messages use the customer's name and your company name, and you can send yourself a test first. Customers can stop your messages from a link in the email or by asking you; an important notice (a closure, a change of address) still reaches them, with your name recorded. SMS goes through your company's own SMS account. Switch it on under Messages settings.

# CHANGELOG — v1.18.44 — 2026-12-05

### Improvements

- **Creating a company shows the modules it will get.** All modules start ticked, choosing a plan ticks exactly that plan's modules, and a company can no longer be created without a module its plan includes. Trial days for a test company start at 14.

# CHANGELOG — v1.18.43 — 2026-12-05

### Improvements

- **The currency is asked on every new invoice when you sell in several currencies.** Nothing is chosen for you, so a dollar sale can no longer go out in your own currency by mistake. The currency of the customer's last invoice is marked "last used", and a customer with their own currency set on their contact shows it with a Change link. An "i" next to Currency explains each case.
- **Cancel a confirmed invoice or bill in one step.** Cancel now asks only for the reason. A document with a payment or credit applied asks you to remove it first.
- **The Inventory dashboard explains why it is empty.** A company without a warehouse sees "No warehouse yet" and a Create warehouse button.

# CHANGELOG — v1.18.42 — 2026-12-05

### Fixes

- **"DEKA just got better": pages left open during an update offer a refresh.** A page opened before an update now shows a short card with a Refresh now button instead of "Error while loading page".
- **Faster Create company page** for DEKA staff: the plan list is read once instead of several times.

# CHANGELOG — v1.18.41 — 2026-12-05

### Fixes

- **No Print & Send on a cancelled invoice.** A cancelled invoice can no longer be emailed to the customer by mistake.

# CHANGELOG — v1.18.40 — 2026-12-05

### Fixes

- **No invoice confirmed without an exchange rate.** An invoice in another currency that has no exchange rate is no longer confirmed at a wrong amount. You are asked to add a rate for that currency first.
- **Clearer reset dialog.** When you reset an invoice or a payment to draft, the button that closes the dialog now says "Close" instead of "Cancel", so it is not confused with cancelling the document.

# CHANGELOG — v1.18.39 — 2026-12-04

### Fixes

- **Correct amounts for invoices in another currency.** A company's own currency always counts at exactly one, so an invoice in another currency is converted with the company's own exchange rate.

# CHANGELOG — v1.18.38 — 2026-12-04

### Fixes

- **Exact exchange rates for every currency.** Exchange rates are now kept to twelve decimal places. Companies whose own currency has a very small value against the currency they invoice in (for example Congolese francs against US dollars) now get the correct amount in their books.

# CHANGELOG — v1.18.37 — 2026-12-04

### Improvements

- **Every company with Inventory starts with a warehouse.** Companies that use Inventory now get a "Head office" warehouse (code HQ) with Receipts, Deliveries and Internal transfers ready to use. Companies that had Inventory but no warehouse get one now. You can rename it under Inventory › Configuration › Warehouses.

### Fixes

- **Typing an item name on an invoice works again.** Typing a description that is not a product into the item box of a customer invoice no longer shows an error.

# CHANGELOG — v1.18.36 — 2026-12-03

### Fixes

- **New companies are ready to invoice again.** A company created from the company page now gets its chart of accounts, journals, taxes, product categories and stock set-up straight away, as before.

# CHANGELOG — v1.18.35 — 2026-12-03

### Improvements

- **Friendlier error pages.** When something goes wrong, DEKA now shows a clear page in your language that says what happened and what to do next, with a button back to work. Pages that are temporarily unavailable, expired or under maintenance each explain themselves.

### Fixes

- **No more dead ends from old links.** Opening a notification or link to a record that was deleted, or that belongs to another company, now takes you to the dashboard with a short notice instead of a "404 Not Found" page.
- **Purchase orders sent to suppliers are always up to date.** Each time you send a purchase order or a request for quotation, the attached PDF is made fresh from the order as it is now.

# CHANGELOG — v1.18.34 — 2026-12-03

### Improvements

- **Your logo on the pick list and delivery slip.** Pick lists and delivery slips now show your company logo above the company name, like invoices and purchase orders.
- **Invoice and credit note numbers without slashes.** New invoices are numbered like INV-2026-00018 and credit notes like RINV-2026-00002, instead of INV/2026/00018. Existing documents keep their numbers. You can change the format under Settings → Sequences.

# CHANGELOG — v1.18.33 — 2026-12-03

### Features

- **Material requests.** In Inventory, under Transfers, someone can ask for products for a location. An approver sends what is in stock as an internal transfer and, when Purchases is available, prepares a draft purchase order for the rest.
- **Batch picking.** Several ready deliveries from the same warehouse can be picked together. One pick list shows each delivery and its customer. Validating the batch validates those deliveries.
- **Pick list and delivery slip.** The pick list now shows the shelf, and the lot or serial with its expiry date, in shelf order. The delivery slip shows the lots that were delivered and their expiry dates. It does not show internal shelf names.
- **Import lot and serial numbers on a receipt.** Paste a list or upload a spreadsheet, download a template, and add supplier numbers to the selected receipt line. Existing numbers stay in place. The import allows over-receipt and shows how far the received quantity is above plan.
- **Your logo on purchase orders.** Purchase orders, requests for quotation and purchase agreements now print on the same layout as invoices and quotations, with your company logo, and show a Taxes column only when a line is taxed. If your company has no logo yet, **Needs attention** on the Overview reminds whoever can edit the company and links to where you add it.

# CHANGELOG — v1.18.32 — 2026-12-03

### Features

- **Bank charges when a customer pays.** When the money that reaches your bank is less than the invoice because the bank kept a fee, open **Record payment**, then **More options**, and type the **Bank charges**. The invoice is marked paid in full, your bank account shows what really arrived, and the fee is booked as a bank fees expense. Use it only when the customer paid the whole invoice.
- **Lot and expiry dates.** For products with expiry dates, each new lot gets its expiry, best-before, removal and alert dates worked out from the product's days (you can still type the supplier's dates). Stock now always goes out earliest expiry first, and a lot past its removal date is no longer picked for a customer by itself. Lots that are expiring soon or have expired, with stock on hand, show in **Needs attention** on the Inventory dashboard, and the Lots list has **Expiring soon** and **Expired** views.
- **FIFO costing.** Companies that value stock continuously can now cost each product category first in, first out: goods sold are costed at what the oldest goods on hand cost. Choose it under **Costing** on the product category. Stock already on hand becomes the first batch at its average cost. If goods go out before any batch is left, they are costed at the last cost and corrected when the next goods arrive. Categories with nothing set keep average cost.
- **Stock counts.** Under **Inventory → Operations → Stock counts**, create a numbered count for a location: it lists the stock there and in the places under it. Press **Start counting**, print the **count sheet** (it does not show the expected quantities), enter what you counted, add goods you found that were not listed, then **Submit**. Only people given the separate permission to apply counts can press **Apply to stock**, which changes all lines at once against the stock as it is at that moment. **Create cycle counts** plans counts for products that are due. Products are ranked A, B or C from the last 12 months of deliveries, and each class has its own count frequency, which you set under **Count frequency**.

### Improvements

- **Dashboard currencies.** Totals stay in your company currency, with clear currency breakdowns and an optional USD estimate. Cash accounts show their own currency beside the company total, and amounts with missing exchange rates are left out and flagged.
- **Reports are easier to start.** The filters are now always open at the top of every report, and the button is called **Generate report**. Choose your filters, press it, and the figures appear.

# CHANGELOG — v1.18.31 — 2026-12-02

### Features

- **Duty paid without a bill.** Customs duty or port charges recorded as an **Expense** can now be added to the cost of the shipment they belong to: open the expense and press **Add to stock cost**.
- **Choose how each charge is shared.** By value, by quantity, by weight or equally. Each charge remembers what you chose last time, so freight can stay "by weight" and duty "by value".
- **The shipment's cost on the purchase order.** A new **Landed cost** tab shows each freight, duty or clearing charge and, for every item, the goods cost, the landed cost and the total cost per unit.

# CHANGELOG — v1.18.30 — 2026-12-02

### Features

- **Landed costs: freight, duty and clearing into the cost of your stock.** On a confirmed supplier bill, press **Add to stock cost**, tick the charges and choose the shipment (purchase order) they belong to. The cost is shared between the goods received on that order by their value, so your stock value, average cost and gross margin include what it took to land the goods. The charge moves out of expenses, so it is not counted twice. Resetting or cancelling the bill takes it back. For companies that record stock value as goods move.

# CHANGELOG — v1.18.29 — 2026-12-02

### Improvements

- **Sales by product: Cost, Gross margin and Margin %.** Each line now shows what the goods cost and what you earned on them, with totals. For companies that record stock value as goods move, the cost is what the delivery was booked at; otherwise it is the product's cost price.
- **Supplier bills show their purchase order.** A bill now names the purchase order it belongs to (a link) and says whether the goods have arrived. If they have not, press **Goods received** on the bill.
- **"Paid expenses" is now simply "Expenses".** "Bills to pay" stays for costs you will pay later.

# CHANGELOG — v1.18.28 — 2026-12-02

### Improvements

- **Bills to pay and Paid expenses:** the two cost menus are now named by what matters, whether you still owe the money. "Supplier bills (pay later)" is now **Bills to pay** (invoices you pay later, and goods for stock) and "Expenses (paid now)" is now **Paid expenses** (money already spent, such as fuel or prepaid electricity).
- **Record a cost:** not sure which to use? Press **Record a cost** on either list. It asks whether it is goods for stock and whether you have paid already, then opens the right form. A monthly electricity bill you pay later is a bill; prepaid units you have already bought are an expense.
- **Companies that record stock value as goods move:** when a supplier bill charges more or less than the goods were received at, the difference now goes into your stock value (or into cost of goods sold for goods already sold), so stock value follows what you actually paid.

# CHANGELOG — v1.18.27 — 2026-12-02

### Fixes

- **Stock value report:** the stock you held when your company started recording stock value now shows as opening value, not as goods that came in.

# CHANGELOG — v1.18.26 — 2026-12-02

### Features

- **Inventory › Reporting › Stock value:** for a chosen period, each product's stock value at the start, what came in, what went out at cost (your cost of goods sold) and the value at the end, exactly as recorded in your books. Choose the period, press Show report, then export to Excel or PDF. For companies that record stock value as goods move.

# CHANGELOG — v1.18.25 — 2026-12-02

### Improvements

- **Companies that record stock value as goods move:** a supplier bill for stocked goods entered without a purchase order now creates the purchase order and receives the goods into stock when you confirm it, so your stock and its value stay right. If your company receives goods later, the receipt waits in Inventory instead.

# CHANGELOG — v1.18.24 — 2026-12-02

### Improvements

- **Companies that record stock value as goods move:** an invoice for stocked goods now always creates its sales order and delivery, so the cost of the goods is recorded when they leave. The "Create sales order" box is ticked and locked, with a note saying why.

# CHANGELOG — v1.18.23 — 2026-12-02

### Improvements

- **Inventory › Settings › Stock valuation** shows whether a company records stock value as goods move, and lets DEKA staff switch a company over after reviewing its product costs.

# CHANGELOG — v1.18.22 — 2026-12-02

### Improvements

- **Groundwork for stock value that follows your goods.** DEKA can now record the value of stock as goods are received and delivered, so profit is right every month and not only when stock stays level. It is not switched on for any company yet: we will switch it on with you, starting with TRACE365, after reviewing your product costs.

# CHANGELOG — v1.18.21 — 2026-12-01

### Features

- **Reports run when you ask.** Every report (Sales, Purchases, Inventory, Logistics and all accounting reports such as Profit and loss, Balance sheet and the ledgers) now opens with its filters only. Choose the period, the grouping and other filters, then click **Show report**. **Export to Excel** and **Export to PDF** appear once the report is shown. Opening a report is instant, even for a large company.
- **Sales forecast.** Sales by product shows, for each product, a **suggested forecast** for next month (the average sold per month over the last three months, rounded up) and **your own forecast**. Click **Set forecast** to keep the suggestion or type your own figure for this month or the next six. Both appear in the PDF.

### Fixes

- **Sales analysis and Purchase analysis** no longer fail when grouped by month.

# CHANGELOG — v1.18.20 — 2026-12-01

### Improvements

- **Sales by product** now shows each product's **SKU**, the customer's **country** and the **unit price**, and can be grouped **by month** with totals for each month.
- Under the list, a new **Stock and next month** section shows, for each product sold, how many were sold, how many are in stock now and the average sold per month over the last three months. The PDF export includes it.

# CHANGELOG — v1.18.19 — 2026-12-01

### Improvements

- **Goods you buy to resell** are now booked to **Cost of Goods Sold** by default, apart from office expenses, so your gross margin is clear. Products and categories with their own account keep it.
- **Expenses** reminds you that goods bought to resell belong on Supplier bills, so they reach stock.

# CHANGELOG — v1.18.18 — 2026-12-01

### Fixes

- **Employees:** the distance-unit fix from v1.18.17 now also updates existing employee records.

# CHANGELOG — v1.18.17 — 2026-12-01

### Improvements

- **Projects and Recruitment charts** with nothing to show now offer **New task** or **Add an applicant** under their heading.

### Fixes

- **Employees:** the home-to-work distance unit is now always one the form offers (Kilometer or Meter). The distance field no longer shows a fixed "km" next to it.

# CHANGELOG — v1.18.16 — 2026-12-01

### Improvements

- **Sales and Purchases charts** with nothing to show for the period now offer the next step, **Create a quotation** or **Create an RFQ**, under their heading, as the dashboard lists already did.

# CHANGELOG — v1.18.15 — 2026-12-01

### Improvements

- **Add Quantity** in Inventory updates stock in one step: **Apply now** is on by default. Switch it off to record a count and apply it later. The dialog no longer asks for a Scheduled At date it did not use.

# CHANGELOG — v1.18.14 — 2026-12-01

### Improvements

- **Record payment** shows **Reference** beside the payment date, for a bank, cheque or Mobile Money transaction number. It was under More options as "Memo".
- **Attendance settings** explain, while attendance is off, why the attendance list is missing and where to switch it on.
- **Installing Attendance or Logistics** now says the next step: switch it on for each company that will use it.
- **Company switcher** shows the full company name when you point at a name cut short on a phone.

# CHANGELOG — v1.18.13 — 2026-12-01

### Improvements

- **Needs attention** says when your company has no warehouse yet, with a link to create one: without a warehouse, stock cannot be recorded.
- The payment method on invoices and bills reads as the way you pay, for example "Cash" or "Mobile Money", instead of "Manual Payment (Cash)".
- On the Overview, the Sales and Purchases figures name the dates they are compared with, as their own dashboards do.
- On the warehouse form, the address "+" opens **New address** with an **Add address** button, so the page no longer shows two "Create" buttons.

# CHANGELOG — v1.18.12 — 2026-12-01

### Features

- **Quick look** on the invoices and credit notes lists: the printed document opens in a panel beside the list, with Print, so you can go through invoices without leaving the list.
- Four new stock reports under **Inventory › Reporting**: **Stock by warehouse** (on hand, reserved, available and value), **Stock ageing** (how long stock has been in the warehouse, in 30-day bands), **Slow movers** (stock that has not gone out for 30 to 365 days) and **Stock forecast** (on hand plus receipts to come, minus deliveries to go out). Each can be filtered and exported to Excel, CSV or PDF.

### Improvements

- A return of goods must come from a finished receipt or delivery and contain at least one quantity; a clear message says why when it cannot be made.
- The purchase orders list loads its figures with fewer database queries.
- The Overview's **To receive** and **To deliver** figures also show backorders, for example "1 late · 1 backorder".
- **Needs attention** lists late deliveries and late receipts, each linking to the late list.

# CHANGELOG — v1.18.11 — 2026-12-01

### Fixes

- Confirming a purchase order, a backorder or a return no longer fails when it runs from an import or in the background.
- Reversing a journal entry or a bill keeps the date, journal and reference you chose. Before, the reversal kept the original document's date.
- Recording a payment and resetting a payment to draft now happen completely or not at all, so a failed step no longer leaves a half-recorded payment.
- [Security] Reversing an invoice or bill through the API accepts only a journal of the document's own company.
- A Zoho export with empty entries is refused with the name of the section to export again, instead of failing halfway.
- The product edit page asks the database for your companies once instead of many times.

# CHANGELOG — v1.18.10 — 2026-11-30

### Fixes

- Admin pages load again after the short outage this evening. Expenditure, tax per document, Send on a draft and the / search shortcut are back.
- Settings are read with fewer database queries.

# CHANGELOG — v1.18.9 — 2026-11-30

### Fixes

- Code no longer shows as text at the top of admin pages. The / search shortcut works as intended.

# CHANGELOG — v1.18.8 — 2026-11-30

### Improvements

- **Print & Send** works on a draft customer invoice and confirms it on the way, as "Mark as sent" does in Zoho. If confirming needs an answer first (unused customer credit, another currency), confirm it first as before.
- Press **/** to jump to search: the list's own search on a list page, otherwise the global search.
- **Expenditure** has its own place in the sidebar: supplier bills, expenses paid now and payments to suppliers sit there, apart from purchase orders.
- Invoices, quotations and purchase orders show the tax computation only when tax is chosen on the lines. Without tax, only the total shows, on screen and when printed.

# CHANGELOG — v1.18.7 — 2026-11-30

### Improvements

- Settings is one list. Companies, Users, Roles, Teams, Custom fields, Sequences and the Zoho import now sit at the top of it under **Company and users**, and the second "Settings" in the top bar is gone. Page names lose "Manage" (Products, Taxes, Orders...). Old links still work.

# CHANGELOG — v1.18.6 — 2026-11-30

### Improvements

- A new customer invoice opens faster: the form no longer re-reads the company and its currencies over and over.
- Purchase settings has **Goods received starts ticked**, set per company. Turn it off and confirming a purchase order leaves the receipt for the warehouse.
- Under **Track inventory**, a product shows its cost price beside the stock: opening stock says what it will be valued at, and an existing product shows its quantity, the cost of each and the total value.

# CHANGELOG — v1.18.5 — 2026-11-30

### Fixes

- [Security] A customer whose company has lost Website access is now blocked from the portal on the next request; shared contacts without a company remain able to sign in.

# CHANGELOG — v1.18.4 — 2026-11-30

### Improvements

- Purchase orders are in one list. Drafts and confirmed orders show together, with tabs for All, Draft, Confirmed, To receive and To bill. Statuses read Draft, Sent to vendor and Confirmed.
- Ticking **Track inventory** on a product now shows its stock: opening stock on a new product (booked as a stock adjustment), the quantity in stock and its value at cost, and a reorder minimum that puts it on the Replenishment list.
- Tick **Goods received** when confirming a purchase order, or press it on a confirmed order, and stock goes up at once. A receipt that still needs a lot or serial number stays open and is named.

# CHANGELOG — v1.18.3 — 2026-11-30

### Features

- A company can send all its email through its own mail server. A Super Admin sets it with **Email and SMS** on the company page; a test message must go through first.
- Companies can send SMS through their own Twilio, Africa's Talking or mNotify BMS account; otherwise DEKA continues to use MSG91.
- Download a one-page monthly financial summary PDF from Accounting Overview, with figures limited to the selected company and its enabled modules.
- Send reminders with invoice PDFs from the invoice list. Company administrators can opt into automatic reminders after a chosen number of overdue days. Invoice-list bulk selections use batches of up to 200 records.
- Company Admins can add a colleague in one short dialog, by invitation or with a password, using their company's existing seats and roles.
- New vendor bills can prepare a payment with Paid now. The bill is confirmed and the payment stays draft for review, posting and application.
- Bank, cash and Mobile Money reconciliation can download a DEKA statement template. A file filled in on that template imports without matching columns. A statement that does not add up, or that is in another currency, is refused.

### Improvements

- The vendor menu now says **Expenses (paid now)** and **Supplier bills (pay later)**, with a one-line hint on each list, so it is clear where money already paid is recorded.

# CHANGELOG — v1.18.2 — 2026-11-30

### Improvements

- Zoho import brings in vendor bills, paid or not, with the vendor payments that settle them, and money paid to a vendor in advance, which stays as credit with that vendor. The comparison checks them month by month and in the bank balances.
- Choose a default currency when adding a customer from an invoice. Invoices and quotations follow the customer's usable currency.

# CHANGELOG — v1.18.1 — 2026-11-27

### Fixes

- Record payment on the invoice list, and a new customer payment, open again: choosing a customer no longer stops the page.
- What's New shows the latest release as soon as it is out.

# CHANGELOG — v1.18.0 — 2026-11-27

### Improvements

- Dashboard navigation loads tenant grants once per request to reduce permission queries.
- Opening an invoice no longer pauses on a long list of lines.
- The nine reports can be saved as a PDF of exactly what is on screen, including the filters and totals.
- Dashboards show the period, the dates and Filters on one row.
- The Accounting overview follows the same two dashboard switches as the other money dashboards.
- A quotation can be marked Won after it is accepted, or Lost after it is declined or has expired. Sales figures stay the same.
- Expenses: the currency sits inside the amount field. With more than five accounts, Paid from becomes a searchable list with the last used account first. A paperclip on the list opens the receipt.
- Invoice lines use shorter placeholders, Item or service and Description, so they fit on a laptop screen.

### Fixes

- Opening a page no longer fails when a menu section and one of its pages both have an icon.
- Record payment and Paid now start on the way you last used for this company.
- Record payment shows the balance left on the invoice, and says when the extra is kept as credit for the customer.
- Confirming an invoice, or recording a payment, asks when the customer has unused credit. Apply is the main answer and settles the invoice from that credit. Don't apply posts the invoice and leaves the credit.
- Record payment on the invoice list, and a new customer payment, pays the amounts you enter on that customer's open invoices with one payment. Pay in full puts an invoice back to its open balance. Saving a customer payment posts it.
- A customer payment with money left over has Refund unused amount, for a Company Admin and up. It pays that amount back through the way you choose, and the payment's history names who did it.
- A new customer invoice's main button is Create and confirm. Save as draft is beside it. Paid now still confirms once.
- A new customer invoice asks the currency with chips on the form, and skips the question when the customer already has a currency.
- A new customer invoice starts with Create sales order ticked for stocked goods. Deliver records the delivery on the invoice, and opens it on the order.
- A bill made from a purchase order is dated on the goods-receipt date. Confirm Order still asks "Are you sure?".
- After a new user chooses a password, they stay signed in and open the dashboard.
- A posted customer invoice can be credited in one step: the whole invoice or some lines, then take it off the invoice, pay it back, or keep it as credit.
- An overdue customer invoice has Send reminder. It emails that customer through the invoice email.

# CHANGELOG — v1.17.20 — 2026-11-26

### Features

- Invoices: schedule customer invoices to repeat weekly, monthly, quarterly or yearly. Each run makes a draft for review and alerts the responsible person. You can pause or stop a schedule, or create its next invoice now. Automatic confirmation and email are optional and off by default.

# CHANGELOG — v1.17.19 — 2026-11-26

### Features

- New Expenses screen beside Bills. Record a cost in one form: date, amount, expense account, the bank or cash account it was paid from, and optionally the vendor, tax, reference, note and a photo or PDF of the receipt. Saving posts it at once in that bank or cash account, so its balance is right straight away. Editing an expense corrects its entry, and deleting it takes the money back out of the books. Both ask for a reason, and both are refused once the period is locked. Changing only the note or the receipt needs no reason and also works in a locked period.
- Expenses: an "Amount includes tax" switch says whether the tax is taken out of the amount or added on top. It starts at the tax's own setting.
- Bank reconciliation: a bank line for money paid out can now be matched to the expense it paid ("Match expense"). DEKA suggests the expense paid from the same account, for the same amount, within a few days. Matching posts nothing again, so the money is counted once. "Match all suggested" includes expenses.

# CHANGELOG — v1.17.18 — 2026-11-26

### Features

- Invoices and bills: one box per line finds your products and services (with their price) or takes whatever you type as a line you price yourself. Each line can have a description that prints on the invoice.

# CHANGELOG — v1.17.17 — 2026-11-26

### Improvements

- On a confirmed invoice or bill, "Pay" is now Record payment, shown as the main button until it is fully paid.
- Recording a payment, including "Paid now" on a new invoice, now needs the payment permission. Sales Managers have it.
- Invoices and bills: lines now say "Add item", "Item / service" and "Qty", for services as well as goods.

### Fixes

- The Zoho Books import page now accepts the export file (it was refused at upload).
- Sales: an order's invoice and delivery status now updates correctly when changed by a user who sees only their own records.

# CHANGELOG — v1.17.16 — 2026-11-26

### Features

- Move from Zoho Books: installation staff can now bring a company's whole Zoho Books history into DEKA: customers and vendors, products, quotations, invoices with their original numbers, payments, expenses and money put in by the owners. Balances match Zoho to the last pesewa, and the matching of accounts and taxes is shown for approval first.
- Zoho comparison: while you use Zoho and DEKA side by side, each check is kept on a page of its own (Settings › Zoho comparison), with the totals and every invoice, payment or expense that is in one system only.

### Improvements

- Invoice and quotation lines can now hold descriptions longer than 255 characters.

# CHANGELOG — v1.17.15 — 2026-11-26

### Improvements

- Invoices: "Create sales order" and "Customer has taken the goods" now appear only when the invoice sells goods. An invoice of services only no longer shows them.

# CHANGELOG — v1.17.14 — 2026-11-26

### Improvements

- Overview: Needs attention now shows deliveries that are ready but not yet validated, with a link to them.
- Bills: the list now says Vendor, shows amounts without a minus sign, has a Paid column, and fits the money on screen.
- Invoices: the email sent with an invoice is now in your language, signed with your name and your company, and no longer mentions a bank account when there isn't one.

### Fixes

- Sales: cancelling a delivery now updates its order's delivery status straight away.

# CHANGELOG — v1.17.13 — 2026-11-26

### Improvements

- "Create invoice" on a sales order now opens the new invoice, ready to check and confirm.
- Only people who may edit a quotation can confirm it.

### Fixes

- [Security] Document numbering (Settings › Sequences) can now be changed only by company administrators, for their own company, and by DEKA staff. Other users can no longer edit, reset or delete number sequences, and shared numbering used by several companies can be changed only by DEKA staff.
- Opening a page you do not have access to now always takes you to the dashboard with a notice, instead of sometimes showing an error page.

# CHANGELOG — v1.17.12 — 2026-11-26

### Fixes

- Invoices: deleting a draft invoice made from a sales order now puts the order back to "To invoice", and asks whether to cancel the order and its delivery too.

# CHANGELOG — v1.17.11 — 2026-11-26

### Features

- New "Convert to invoice" button on quotations: one click confirms the quotation, creates its invoice and opens it, so you can check it before confirming.

# CHANGELOG — v1.17.10 — 2026-11-26

### Fixes

- Invoice lines without a product now show as "No product" in Sales by product and on the Sales dashboard. Each counts once, including on invoices made from a sales order.
- Sales: orders whose past sales were recorded as already delivered no longer show as "waiting for delivery" on the Sales dashboard.

# CHANGELOG — v1.17.9 — 2026-11-25

### Fixes

- Records followed by a contact that was later deleted now open normally. The contact shows as "(deleted)" in the followers list and can be removed.
- Deleted contacts no longer receive emails or notifications about records they used to follow.

# CHANGELOG — v1.17.8 — 2026-11-25

### Features

- Invoices and bills can now have a line without a product: type a description, choose the account, the quantity and the price, and add a tax only if it applies.

# CHANGELOG — v1.17.7 — 2026-11-25

### Features

- Administrators now have a Developers tab under Help. It explains how to connect to the API and lists, with ready-to-copy examples, the API for the modules your company uses.

# CHANGELOG — v1.17.6 — 2026-11-25

### Fixes

- Paying an invoice no longer moves its posted lines to a different income or expense account when the product's account was changed after the invoice was posted.

# CHANGELOG — v1.17.5 — 2026-11-25

### Fixes

- The API reference at /api/docs opens again. You now need to sign in to see it.

# CHANGELOG — v1.17.4 — 2026-11-25

### Fixes

- The Sales dashboard's number of sales and average sale now count invoiced sales, the same sales that make up Revenue. Orders not invoiced yet no longer lower the average.
- "Needs attention" on the Overview now shows customer invoices still in draft, with their total and a link to the draft invoices.

# CHANGELOG — v1.17.3 — 2026-11-25

### Fixes

- Dashboards show money in full below 100,000, for example $3,750.00 instead of "$3.8K", so figures match your invoices and bills. Only amounts of 100,000 and more are shortened ($125K, $1.2M).

# CHANGELOG — v1.17.2 — 2026-11-25

### Improvements

- Bank Reconciliation now shows a balance check for each cash, bank and Mobile Money account: the statement balance, the balance in the books, the difference, and whether the account is clean.
- "Match all suggested" matches, in one step, every bank line that has exactly one matching payment.
- Each bank account remembers the columns of its last statement import, so the next import is already filled in. You can also type the statement's closing balance.
- "Cash at bank" on the dashboard now says it counts reconciled money only, and opens Bank Reconciliation.
- The Projects card no longer shows "0% done" when there are no tasks.
- The guide says which way to start a sale: a quotation first, or an invoice straight away.

# CHANGELOG — v1.17.1 — 2026-11-25

### Improvements

- Posting an invoice or bill in another currency that is dated an earlier day: the summary now also says what it would come to at the latest exchange rate, and a "Post at the latest rate" button posts it at that rate instead. Plain Confirm still uses the rate of the document's date. The choice is recorded in the document's history under your name.
- On a phone, "What currency was this sale in?" opens as a panel from the bottom of the screen, with large full-width buttons and the rate in big type.
- The Accounting app's customer payments list shows this month's money received and number of payments above the list, the same figures as in the Invoices app.
- The purchase orders and payments lists show the date under each number, and the company a contact works for under their name, as the invoice list does. The separate date column is still available from the column picker. The sales orders and quotations lists show the customer's company under their name and keep the Order Date column.

# CHANGELOG — v1.17.0 — 2026-11-25

### Improvements

- Russian and Swahili are now languages you can choose, next to English, Arabic, Spanish, French and Portuguese (Brazil). These translations are machine-assisted. If a phrase sounds wrong, a native speaker's correction is welcome, and English stays one click away.
- Corrected wording on several screens, in every language: activity types are no longer titled "Departments", creating a lot says "Lot created", time-off allocations, accrual plans, mandatory days and public holidays confirm the right action, resume entries no longer say "Skill Level", and employment types, job positions and skill types say what was saved.
- Dashboards open on the year to date and compare it with the same days last year. A bar above each dashboard shows the period and switches it in one click: This month, Last 30 days, Year to date or Last year.
- The Sales, Purchases and Invoices tabs are laid out the same way: four key figures first, then the main chart, three breakdowns, and the lists two to a row. The separate rows of count tiles are gone; their numbers are in the key figures.
- Long periods are charted by week or by month instead of by day, so a year reads as twelve bars instead of hairline spikes.
- Sales has a "Quotations" breakdown: how many of the period's quotations became orders, are still open or were cancelled. Purchases shows "To receive": confirmed orders whose goods have not all arrived.
- When a period has nothing in it, the dashboard says when the latest record is, instead of only showing zeros.
- Sales dashboard: the "Monthly Sales" chart adds up to the Revenue figure above it. It counted confirmed orders that were not invoiced yet. It also draws the compared period's months beside this period's.
- Invoices dashboard: the customer revenue ring and the salesperson bars now deduct credit notes, so they add up to the "Total invoiced" figure beside them.
- Sales dashboard: the breakdowns by salesperson, category, customer and product say what they count (confirmed orders and invoices made without an order), and a customer's number of sales no longer counts a credit note.
- Overview: the date and clock in the welcome banner no longer change format a moment after the page opens, and "Updated" shows your own local time.
- Dashboard figures show their full comparison ("New vs 1 Jan 2025 – 31 Dec 2025") on a line of their own instead of cutting it off.
- Purchases dashboard: the supplier ring, top suppliers, top products and top orders count confirmed orders only, like the "Spend" figure. They also counted requests for quotation and cancelled orders.
- Accounting dashboard: on each journal card, the due-date chart deducts credit notes and vendor refunds, so it adds up to "To Pay". "Late", and the Overdue list it opens, include partly paid invoices past their due date.
- Logistics dashboard: "In transit" includes shipments that have been picked up, so it and "Out for delivery" add up to the Overview's "On the road".
- Dashboards refresh themselves at most every 5 minutes. The Projects, Recruitments, Logistics and Time Off figures refreshed every few seconds, which slowed the application for everyone with a dashboard open.
- The payment text message to a customer states one currency: it added an order's dollar and cedi invoices together, and counted a credit note as more invoiced.
- Dashboard figures show their change as a coloured pill with an arrow (▲ 12% green, ▼ 4% red), and the Sales and Purchases headline figures have an icon, like the other cards.
- The main chart on Sales, Purchases and Invoices has a switch to group it by day, week, month or year. "Automatic" keeps the grouping that suits the period. "Monthly Sales" is now "Sales over time".
- Invoices and the Overview: "Money in and out" shows the two as paired bars, with both totals and their change against the previous period above the chart.
- The revenue, supplier and customer rings list each slice's amount and share below the ring. Their centre total now follows the filters; it kept the first period's figure after a filter was changed.
- Sales dashboard: a new "Order activity" row shows how many of the period's orders are to deliver, delivered, to invoice and invoiced. Each opens the order list on that view; the order list has new "To Deliver", "Delivered" and "Invoiced" views.
- On the invoice and bill lists, a contact who works for a company has that company's name under their own.
- Confirming an invoice or bill in another currency now first shows its total in your company currency, at the document's own exchange rate, and the date that rate belongs to, before it is posted.
- The vendor bills, purchase orders, sales orders and payments received lists now show this month's figures at the top, the same as on their dashboards. These figures stay hidden for users who are not allowed to see money figures.
- The invoice list opens with this month's figures above it: total invoiced, number of invoices, paid and unpaid, each with its change against the same number of days just before. They are the same figures as the Invoices dashboard and show for people who can see that dashboard.
- Every dashboard list (orders, quotations, invoices, bills, requests for quotation, customers, vendors and products) has a "View all" button that opens the whole list. Vendors in the Purchases dashboard open when clicked.
- New company setting "Ask which currency each sale is in". When it is on and the company has more than one currency, a new invoice first asks for the currency. For a foreign currency it shows the day's exchange rate, which you accept or correct, and the invoice keeps the rate you confirmed. A corrected rate is noted in the invoice's history. The rate you kept is shown under the currency, and "Currency and rate" at the top of the page lets you change it. New quotations and sales orders ask the same question, and an invoice made from the order keeps its rate.
- The company form shows which currencies the company can use on documents right now.
- Purchase agreements offer only the company's own currencies, like the other documents.
- New report under Accounting › Reporting: "Multi-currency". Per currency, what was invoiced, received and is still open, in that currency and in the company currency at the rates booked, what the open amount is worth at today's rate, the exchange gains and losses booked, and the documents behind the figures. It can be exported to Excel.
- Payments received show an "Unused amount" column: the part of a payment not yet matched to an invoice or bill. It is in the export too.

# CHANGELOG — v1.16.13 — 2026-11-24

### Fixes

- A sales order in another currency is now counted at its value in your company currency on the Sales dashboard and in the sales reports. Before, a 1,180 GHS order in a dollar company counted as $1,180. An order made from an invoice uses that invoice's exchange rate.

# CHANGELOG — v1.16.12 — 2026-11-24

### Fixes

- [Security] Removed a database administration tool that was included in the application files. It was not reachable from outside, but it does not belong in a deployed system.

# CHANGELOG — v1.16.11 — 2026-11-23

### Fixes

- Printed documents show "Page 1" in the footer instead of "Page 1 / 0".
- When a company's branding colour is very light, printed documents use a dark table header so the column names stay readable.

# CHANGELOG — v1.16.10 — 2026-11-23

### Fixes

- "Print" on an invoice or quotation preview downloads the PDF again. In v1.16.9 it showed an error instead.
- A document with an empty note no longer prints a "Notes" heading with nothing under it.

# CHANGELOG — v1.16.9 — 2026-11-23

### Improvements

- Invoices, bills, credit notes, refunds and quotations print in a new, cleaner layout: your logo and tax ID at the top, the customer beside the date, terms and due date, numbered lines with their description and amount, each tax on its own line (for example NHIL/GETFund and VAT), the amount paid and the balance due, your bank details and notes, and page numbers.
- Quotations can be downloaded as a PDF from their preview ("Print").
- Payments received: the list shows which invoice each payment settled and its reference, filters by year and month, and totals what is shown, so you can see what was received in a month or a year. The export includes the invoice numbers and references.
- Invoices list: the date shows under the invoice number, a "Paid" column shows what has been received, the amount still due is in red, and the Draft, To pay and Overdue tabs show how many invoices they hold.

### Fixes

- The invoices list showed the amount due of an invoice in another currency in your company currency, with the invoice's currency sign. The payments list did the opposite for the payment amount.
- Two invoices printed or e-mailed on the same day could share one PDF file, so a customer could receive another customer's invoice.
- The invoices list's "Overdue" tab includes invoices that are partly paid and past their due date.

# CHANGELOG — v1.16.8 — 2026-11-23

### Fixes

- Employees › Attendance reporting (Lateness, Overtime, Absence) opens again for managers and administrators. It showed a server error to anyone allowed to see everyone's attendance.
- On a phone, the cross that clears a picker and the small "Open" and "Configure" links are easier to tap.

# CHANGELOG — v1.16.7 — 2026-11-23

### Improvements

- Contacts have a "Default Currency" (Sales & Purchase tab). Invoices, bills and purchase orders for that contact open in it, so a customer or supplier you deal with in dollars no longer needs the currency changed by hand each time. Without one, bills and purchase orders open in the currency of your Vendor Bills journal, and invoices in that of your Customer Invoices journal, else your company currency.
- Invoices, bills and purchase orders in another currency show their value in your own currency beside the total, for example "≈ GH₵ 44,257.50 · 1 USD = 11.80 GHS", and in the lists under each amount. The rate is the document's own.
- Phone top bar: scrolling down hides the top row so the list gets more room, and scrolling up brings it back; the page tabs stay. The Menu button is an icon, the company name has more room, and the tabs fade only at the edge that has more.

### Fixes

- Phone list cards name each value ("Price", "On Hand", "Forecasted"…) and leave out empty ones. Product cards showed two unlabelled prices, a bare 0 and two quantities that looked the same.
- The company page stacks its cards on a phone. The name broke mid-word and the logo ran out of its card.
- While viewing as another user, the orange banner no longer covers the page tabs on a phone.

# CHANGELOG — v1.16.6 — 2026-11-23

### Fixes

- "Invoices" in the sidebar opens your invoices again, with Credit Notes, Payments, Products and Customers beside them. Since v1.16.1 it opened Bank Accounts, and customer invoices were a tab inside Sales. Bills stay under Purchase.

# CHANGELOG — v1.16.5 — 2026-11-23

### Fixes

- [Security] The "Preferred payment method" on invoices and bills lists only your company's payment methods. It listed every company's, and the new invoice page loaded more slowly because of it.
- Overview, Purchases: the spend tile counts purchase orders ("3 orders") instead of saying "No sales".

# CHANGELOG — v1.16.4 — 2026-11-22

### Fixes

- Dashboard trends compare with the right period again. The Sales dashboard read "vs 31 Dec – 30 Dec" instead of last year, and a comparison with an earlier year now names it, for example "vs 1 Jan 2025 – 31 Dec 2025".

# CHANGELOG — v1.16.3 — 2026-11-22

### Improvements

- Dashboard: the invoiced and billed totals now deduct credit notes and vendor refunds, and "Unpaid" includes partly paid invoices.
- Sales dashboard: top quotations are ranked by their value in your company's currency, so a dollar quotation no longer sits below a smaller one in local currency.
- Empty dashboard lists say "Nothing in this period yet" and offer the next step, such as "Create a quotation" or "Record a bill", when you are allowed to take it.
- Overview: "To collect" and "To pay" show how much is owed in each currency when there is more than one, and an open invoice in another currency shows the amount in that currency.
- The Sales dashboard tiles now also say what they compare with.

# CHANGELOG — v1.16.2 — 2026-11-22

### Improvements

- Dashboard trends say what they compare with, for example "+12% vs 1 Oct – 31 Oct".
- In Sales, the top customers table counts "Sales" (orders and invoices made without an order), not only orders.

### Fixes

- Clicking Sales or Purchase in the menu opens Orders again. Since v1.16.1 it opened the new Invoices or Bills tab first.

# CHANGELOG — v1.16.1 — 2026-11-22

### Improvements

- Customer invoices are now under Sales, as an "Invoices" tab next to Orders, and vendor bills are under Purchase as a "Bills" tab. Companies without Sales or Purchases keep the Invoices menu as before.
- Every customer and contact page has an Invoices tab listing that customer's invoices and credit notes.
- Lists load faster: permission checks are no longer repeated for every row.

### Fixes

- The Bills tab on a contact listed every document of that contact, customer invoices included. It now shows only bills and vendor refunds.

# CHANGELOG — v1.16.0 — 2026-11-22

### Features

- "New direct sale" on Invoices and on Sales → Orders: a counter sale in one save. The invoice opens with Walk-in Customer, "Paid now", the sales order and "Customer has taken the goods" already set; change anything before saving.
- "Print receipt" on a confirmed invoice prints a till-style receipt with the items, total and amount paid.
- Exchange rates now update by themselves every day, for every active currency and every company. A rate you enter for a day is kept.

### Improvements

- The company page's Administrator section lists each administrator with Set password and Manage buttons, has an "Add administrator" button that sends an invitation or sets a password, and shows invitations still waiting with Resend and Copy link.
- Sales Orders and Quotations open on all records instead of only your own, and the list shows the order date.
- Dashboard trends are honest: a figure with nothing before it says "New" instead of "+100%", a small number shows the real change ("+3"), and for costs and unpaid bills a rise is shown in red.

### Fixes

- Creating an invoice with "Paid now" but no lines shows a message instead of an error page.
- The Accounting journal cards (To Validate, Late, To Pay and the chart) add amounts in your company's currency. A company invoicing in dollars and its local currency saw the two added together.

# CHANGELOG — v1.15.0 — 2026-11-22

### Features

- Invoices can create their sales order: tick "Create sales order" on a customer invoice and, when the invoice is confirmed, a confirmed sales order is made from it, so the sale appears in Orders, Sales reports and the dashboards exactly once.
- "Customer has taken the goods" on the same invoice records the delivery as done straight away (stock goes down); untick it to leave the delivery for the warehouse. Each company chooses the default under Sales settings, "Customers take the goods when invoiced".
- The invoice page shows its sales order and the delivery status, with a "Mark as delivered" button for goods delivered later.
- Cancelling or resetting such an invoice cancels its sales order and any delivery not done yet.

### Improvements

- Recent items in quick navigation are kept per company, so after switching company they no longer link to pages you cannot open.

### Fixes

- Applying one stock count no longer clears the other counts waiting to be applied.
- Barcode no longer appears in the menu of companies that do not have it.
- "Reset to Draft" on a paid payment now resets the payment as well as its journal entry.

# CHANGELOG — v1.14.2 — 2026-11-21

### Fixes

- After your session expires, pictures and files now send you to the sign-in page instead of an error.

# CHANGELOG — v1.14.1 — 2026-11-21

### Fixes

- The "Revenue by category" ring and other ring charts no longer show a stray 0 to 1 scale beside them.

# CHANGELOG — v1.14.0 — 2026-11-21

### Improvements

- Sales made by invoicing directly, without a sales order, now count as
  sales everywhere in Sales: the number of sales, the average sale, top
  sales, the Overview card and the Sales analysis report (as well as revenue,
  products, categories, customers and salespeople).
- Invoices show the salesperson next to the customer. It starts as you, or
  as the customer's own salesperson, and lists only your company's people.
  Invoices made without a sales order now count for their salesperson on the
  dashboards. Earlier invoices with no salesperson count for the person who
  created them.
- Payments show how they were paid (Cash, Bank, Mobile Money) instead of
  "Manual Payment", on the invoice, the journal items and the payments list.
- Behind the scenes, the forms and lists of most modules were reorganised to
  match the latest upstream layout. Screens look and work the same; future
  improvements can now be adopted faster.

### Fixes

- The "Revenue by category" ring no longer shows a stray scale beside it.

# CHANGELOG — v1.13.1 — 2026-11-20

### Fixes

- The sales figures on the Overview and the Sales dashboard load again. The
  daily revenue chart stopped them from opening.
- Opening a page that you or your company cannot use now takes you to the
  dashboard with a short message, instead of an error page.
- Invoices made without a sales order now count on the Sales dashboard: top
  products, revenue by category, top customers, salespeople and the monthly
  chart. An invoice made from an order is not counted twice.
- The "Sales by product" report now also lists products sold on invoices made
  without a sales order, so paid invoices show up per product.

# CHANGELOG — v1.13.0 — 2026-11-20

### Features

- Add a new customer straight from the invoice: press "+" next to the
  customer field and enter a name, and optionally an email and phone.
- Administrators can choose, per user, whether they see the dashboards
  ("See dashboard") and the money dashboards for sales, invoices,
  purchases and accounting ("See money figures"). Both are on for
  everyone until changed.
- Sign in with your email or a username. Administrators can give a user a
  username, and you can set your own on your Profile page.
- Recording a payment is quicker: the Pay window asks how it was paid, how
  much and when; everything else waits under "More options".
- Cash, Bank transfer and Mobile Money are ready to use as ways to pay, each
  with its own account, and you can add your own (for example Wave or Card)
  from the Pay window.
- "Paid now" on a new invoice confirms it and records the full payment in one
  step, for cash and walk-in sales.
- Add a new product or service straight from an invoice line with "+".
- Changing a quotation's currency now converts every line, as on invoices,
  and warns you when there is no exchange rate.

### Improvements

- Sales revenue now counts every invoice, including invoices made without
  a quotation or sales order.

- Emails from DEKA now carry the DEKA logo and name at the top and amber
  buttons, so you can recognise them at a glance in your inbox.
- Invitation emails name the company and the person who invited you, say
  when the invitation expires, and include a plain link in case the button
  does not work.
- On a phone, lists show each record as a card: the number or name on top,
  the details under it, and the actions at the end, with no sideways
  scrolling.

### Fixes

- The Guide no longer causes errors in the background when it opens.
- The new purchase quotation no longer scrolls sideways on a phone.

# CHANGELOG — v1.12.5 — 2026-11-19

### Fixes

- Creating a user no longer stops silently: the new user starts in your
  current company, and if something is still missing, a message names the
  fields to fill in.
- Choosing "Company Admin" for a user now adds the business role too, so
  the new administrator sees the company's screens straight away.
- The "Money in and out" chart on the Overview shows payments on the day
  they were made, so money received today appears today, even for older
  invoices.
- Your profile picture shows again after switching company.
- Invoice, bill, payment and purchase lists sort again when you click a
  column heading. They still open with the newest first.

# CHANGELOG — v1.12.4 — 2026-11-19

### Fixes

- Invoices in your company's own currency (for example GHS) can be paid
  again. The payment window now uses the invoice's currency, not the bank
  journal's.
- If a payment cannot be prepared, you now see a clear message instead of a
  technical error, and our team is notified automatically.
- New companies are ready to invoice and take payments straight away:
  accounting (chart of accounts, journals, taxes and payment methods) is set
  up automatically. Existing companies that had not set it up are set up
  too.

# CHANGELOG — v1.12.3 — 2026-11-19

### Fixes

- Invoices can be marked paid again in every company. Companies whose
  accounting was set up after installation had no payment method on their
  bank and cash journals, so the payment could not be recorded. They now
  get "Manual Payment" in and out automatically.

# CHANGELOG — v1.12.2 — 2026-11-19

### Fixes

- Switching an invoice to another currency now converts every line and
  updates the totals and currency symbol straight away.
- When no exchange rate exists between two currencies, the invoice now says
  so and leaves the prices as they are, instead of copying them at 1:1. Add
  the rate under Configuration → Currencies.
- The invoice lines now say that a unit price changed on the invoice applies
  to that invoice only; the product keeps its own price.

# CHANGELOG — v1.12.1 — 2026-11-19

### Fixes

- [Security] Accounting entries in a locked period can no longer be
  deleted. Closing a month now protects its posted entries from deletion as
  well as from changes.

# CHANGELOG — v1.12.0 — 2026-11-16

### Improvements

* The Overview now has Projects, Recruitment and Logistics tabs next to Accounting and Inventory; the separate dashboards are gone from the top bar (old links open the matching tab).
* The Overview "All" page matches the approved design: Sales shows its three figures side by side, and the module cards fill even rows.
* Tax groups now live under Taxes: open them with the "Tax groups" button on the Taxes list.
* On the new-company form, Country sits next to the company name.
* Scrollbars are hidden throughout; pages still scroll as before.
* What's New shows hotfixes inside their release, marked with the hotfix version, instead of as separate sections.
* Billing plans can be switched back on after being deactivated.

### Fixes

* Exchange rates below 1 can be entered, so currencies stronger than the US dollar (euro, pound) can be switched on.

# CHANGELOG — v1.11.3 — 2026-11-16

### Fixes

* [Security] A record can only be saved in a company you belong to. Before, a request could place a record in another company.

# CHANGELOG — v1.11.2 — 2026-11-14

### Fixes

* Company administrators now see all eight ready-made roles, including Finance Manager, HR Manager, Sales Manager, Inventory Manager and Logistics Manager. Permanently deleting records stays with installation staff.

# CHANGELOG — v1.11.1 — 2026-11-14

### Improvements

* Company administrators can now give their users the ready-made roles (Finance Manager, Accountant, HR Manager and the others), and see every module their company has. The administrators' role is now called "Business Administrator".
* The Activity log names the record that changed ("Partner: Ada Mensah") instead of a number.
* Module names on the company form are readable ("Time Off" instead of "time-off"), and the plan list explains when no plans exist yet.
* When an administrator set your password, a message now says to choose your own; after changing it you are told to sign in again.

### Fixes

* Role names show as written ("HR Manager", not "Hr Manager").
* Companies in every OHADA country (Cameroon, Senegal, Côte d'Ivoire and the others) now start with their country's standard VAT rate, not a generic 15 %. You can change it under Accounting → Configuration.

# CHANGELOG — v1.11.0 — 2026-11-14

### Features

* Accounting set up for your country: companies in Ghana and Zambia start with local tax and payroll accounts (for example SSNIT, Tier 2, NAPSA, PAYE) and their VAT rate; companies in Congo and the other OHADA countries start with the SYSCOHADA chart in French. Every other country keeps the standard chart. Everything stays editable under Accounting → Configuration.

### Fixes

* Taxes copied when a new company sets up its accounting now keep their posting accounts.

# CHANGELOG — v1.10.0 — 2026-11-14

### Features

* Accounting: Cash Flow report. Cash at the start and end of a period, and the money in and out in between, grouped as operating, investing and financing. Export to Excel.
* Sales by product and Purchases by product reports: quantities and amounts per product or category, in company currency, with Excel export. Purchases also shows how much was received.
* The Overview has an Accounting section and card: cash at bank, bank lines still to reconcile and draft journal entries, with a "Reconcile bank" shortcut.
* Company currencies (installation staff): choose which extra currencies a company may use on invoices, bills, quotations, purchase orders, payments, journals and Logistics shipments and expenses. Companies without a list keep every active currency. The API applies the same list.
* Super Admins can change a company's base currency even after it has posted entries, from "Base currency" on the company page. You confirm a warning showing how many posted entries exist and give a reason; the change is recorded. Earlier entries keep their own currency and rate.
* Ready-made roles: Finance Manager, Accountant, HR Manager, Payroll Officer, Sales Manager, Inventory Manager, Logistics Manager and Standard Employee. Edit them under Roles; your changes are kept.
* Companies list (installation staff): a Setup status for each company (Active, Invited, Invitation expired, No administrator, Closed), a filter for it, and "Resend invitation" for a company whose administrator has not signed up yet.

### Fixes

* The Inventory card on the Overview now shows only to people who may open the Inventory overview, and only in companies that use Inventory.

# CHANGELOG — v1.9.0 — 2026-11-13

### Features

* Accounting: Tax Summary report. For any period, each tax (for example VAT, NHIL and GETFund) with its taxable amount, the tax collected on sales and paid on purchases, and the net to pay or reclaim. Credit notes reduce it. Export to Excel.
* Reports: one page listing every report you can open, grouped by module, with a search box.
* Sales analysis and Purchase analysis reports: confirmed orders in company currency, grouped by customer or supplier, salesperson or buyer, or month, with totals and Excel export.
* Accounting: Bank Reconciliation. Import your bank statement (CSV), then match each line to the payment it confirms (the payment becomes Paid) or book it to an account, for example bank charges or interest.
* Activity log (Settings): see who created, changed or deleted what in your company, with the old and new values and the reason given. Filter by person, record type, action and date, and export to Excel. Deletions are now recorded too.

### Improvements

* The Overview has a new design. The greeting shows the date, how many things need you today as clickable chips, your local time, and a "New invoice" button with other shortcuts beside it.
* The Overview's All tab is now one board: Sales (revenue, orders and how many quotations became orders, each with its trend and a small chart), money in and out with an optional comparison to the previous period, Purchases with spend by supplier, Needs attention, and Invoices with paid, open and overdue amounts and the invoices to chase.
* Below it, "Across the company" shows the key figures of Inventory, Projects, Recruitment, Employees and Logistics. Only the modules your company uses appear.
* The Overview refreshes itself every 5 minutes.
* Attendance now appears inside the Employees menu.
* The Plugins page shows each module's own version number.

# CHANGELOG — v1.8.1 — 2026-11-13

### Improvements

* Reopening a confirmed invoice, bill, credit note, refund or payment (Reset to draft) now asks for a reason, for example "customer asked for a 10% discount". The reason is kept in the document history.

# CHANGELOG — v1.8.0 — 2026-11-13

### Features

* Accounting: lock a closed period. "Lock date" on Journal Entries stops anyone posting, changing, cancelling or deleting entries dated on or before it. Old invoices can still be paid. Only a Company Admin, or someone given "Unlock period", can move it.

### Improvements

* The app is now called DEKA Central, by 365 Systems.
* The dashboard greeting now tells you what needs you today (for example "3 invoices overdue · 2 bills due this week") and has quick buttons for a new invoice, bill, quotation or purchase request.
* The Overview's All tab is now a short summary: the headline figures with their trend against the previous period, one chart of money in and out, and a "Needs attention" list that links to each item. Each module's tab still has all its charts and lists.
* On a phone, the pages of the module you are in now show as a row of tabs under the top bar. The Menu lists only the modules, so switching module takes fewer taps.
* What's New starts at version 1.5.0.
* What's New has moved from the top bar into your profile menu, next to the version. A red dot on your picture means there is something new to read.
* On the Overview, Sales, Purchases and Invoices are now tabs above the filters. Pick one, or All.
* The dashboard greeting has a soft gradient in your company's colour behind it.
* On a phone, the Overview tabs fade at the edge when there are more to scroll to.
* In What's New, clearing the search or filters goes back to showing only the latest release open, and the search box no longer shows its label twice.

* Creating a company is simpler: choose the plan on the same form (it starts at once and sets the modules and seat limit), give the administrator a name when you set their password, and the optional address, branding and contact details start folded away.

### Fixes

* Changing a filter on a dashboard with many charts no longer fails.
* A mistyped record address now shows "Not found" instead of a server error.

# CHANGELOG — v1.7.1 — 2026-11-12

### Improvements

* The "At a glance" cards on the Overview open the list they count, such as open quotations or invoices to collect
* What's New has a search box, category filters, a PDF download and a megaphone in the top bar that shows a dot when there is a release you have not read

# CHANGELOG — v1.7.0 — 2026-11-12

### Features

* Logistics: plan and track shipments, vehicles, trips and deliveries, collect proof of delivery on a phone, print waybills, invoice customers and record trip expenses, with a dashboard and reports
* Drivers can capture proof of delivery from a one-time link, without an account
* A customer's page shows their recent shipments, and their open charges for people allowed to see shipment amounts
* Shipment, delivery performance, profitability, vehicle and driver reports, each exportable with its filters
* New dashboards for Invoices, Sales and Purchases, and a richer Recruitment dashboard, showing only your company's figures
* Attendance: clock in and out from the dashboard, see who is in, correct entries with a reason, and report lateness, absence and overtime
* A welcome banner on the dashboards greets you by name, with your role, company, date and work location

### Improvements

* Attendance and Logistics can each be switched on or off per company, without losing existing records
* A forgotten clock-out is closed automatically after 12 hours (you can change the limit) and flagged for review, so it does not inflate worked hours
* Attendance records location and network details only when the company turns that on
* Proof-of-delivery photos and signatures are stored privately and can only be opened by people in the same company
* A sales order for a delivery service can create a draft shipment, without fixing its route or date yet

### Fixes

* [Security] Settings pages, overviews and dashboards in Sales, Purchases, Accounting, Inventory, Projects, Recruitment and Time Off again require their own permission
* [Security] Dashboard widgets check both the module and their own permission
* The Project charts "Tasks by state" and "Tasks by stage" load faster, and "Tasks by stage" no longer shows zero for every stage when no start date is chosen
* [Security] Logistics actions, reports, exports, documents and delivery files are limited to your own company
* [Security] Delivery links work once, expire, can be revoked, and are protected against guessing

# CHANGELOG — v1.6.0

### Features

* Document numbering for invoices, sales and purchase orders, scraps and manufacturing orders: choose the prefix, length, step and when it restarts (Settings → Sequences). Numbers no longer skip or depend on internal record ids
* Taxes can be calculated from a formula based on unit price, quantity and subtotal, with a minimum or maximum
* API tokens (Settings → API Tokens): give an integration its own token, read-only or read/write, see when it was last used, and revoke it
* A What's New page under Help shows these release notes
* A "Late" view in Inventory lists every operation past its deadline or scheduled date
* Contact lists can be filtered to employees, customers or vendors
* Errors are reported automatically to the support team, so problems are found and fixed sooner
* Your company logo now shows on the login and password-reset pages

### Improvements

* Each API token has its own request limit, so one busy integration cannot slow down another
* A read-only API token cannot change data
* The API always answers errors in a format integrations can read
* Amounts use your company's currency by default
* You can show a password while typing it in the user form
* Sending a purchase order warns you when a vendor has no email address, instead of reporting success
* Fixed errors on forms with many nested rows
* A new company's journals no longer pick up another company's bank account, and copied records use the right company's currency
* Problems while creating product variants are now recorded instead of being hidden

### Fixes

* [Security] Text shown in record history and notifications can no longer run code entered elsewhere in the application
* [Security] The logo address can no longer be used to open other stored files
* An invoice's payment status now updates once it is paid
* The vendor's bank account now shows in the Pay window
* Saved list views no longer cause an error
* Editing an employee no longer fails with a database error
* Currency conversion is applied in requests for quotation, purchase order and quotation totals
* A company's currency can no longer be changed once it has journal entries
* Deleting a currency that is still in use now explains why it cannot be deleted
* Printing an invoice no longer fails when files are kept in cloud storage
* The applicant categories list no longer fails when sorted
* Saving a company with no currency no longer causes an error

# 🚀 CHANGELOG — v1.5.0

### 🧩 Features

* Added multi-company (multi-tenancy) support with company scoping, allowed-companies access control, cross-company transfer guards, and a company switcher
* Added Maintenance module
* Added Putaway Rules for inventory operations
* Added Time-off dashboard widget
* Added Inventory dashboard widgets
* Added quick "next transfer" navigation across chained inventory operations
* Added a system-wide command palette (Ctrl+K / Cmd+K) for keyboard-only search and navigation across records, pages, and actions
* Added native barcode scanning support (Barcode plugin)
* Added PostgreSQL database support
* Added Inventory Reporting cluster and UOM Category resource
* Added Filament database and email notifications for chatter activity (mentions, assignments, and record updates)
* Unified Settings pages across plugins
* Unified Product resource across plugins
* Implemented nested order resources (Deliveries, Invoices, Receipts, Bills under Orders)
* Added bulk lot/serial number generation
* Added consolidated Spanish (es) locale
* Added Brazilian Portuguese (pt-BR) locale
* Added Arabic localization for the Plugins resource
* Added branding settings and middleware for dynamic panel customization
* Added dashboard date-range filter widget
* Integrated custom fields functionality across Accounting, Products, Projects, Recruitment, Sales, Security, Time-off, Timesheets, and Website resources
* Blocked plugin uninstall when dependent plugins exist
* Added customer Portal Access management for partners (grant/revoke access, change or send portal password reset from the admin panel)

### ✨ Improvements

* Added `trustProxies` middleware for improved proxy handling
* Added Docker setup for the production environment
* Simplified Docker image publishing logic and enhanced tag handling
* Added Playwright tests for the Website plugin
* Added pull request template
* Updated README
* Removed redundant Arabic translation file
* General code refactor
* Added picking description to inventory operation moves
* Added reusable column-manager traits for repeaters
* Hardened `WarehouseFactory` to ensure unique warehouse names/codes
* Updated default company seeding and admin user setup on install
* Fixed failing test suite
* Enhanced availability check to include the WAITING state
* Dashboard date filters now default to the start of the year
* Removed a redundant redirect
* Upgraded Filament to v5.7.3
* Upgraded Filament to v5.7.1
* Added on-hand and forecasted quantity columns to the products table
* Added an excess-quantity tooltip to the return action form
* Added more test coverage
* Updated `IN_PROCESS` payment status color for consistency
* Added unit test coverage for the Accounting plugin
* Added unit test cases
* Refactored plugin navigation system
* Refactored settings retrieval into a centralized function
* Fixed duplicate DB queries in the plugin manager's `isPluginInstalled` check
* General performance optimization
* Removed stray comments
* Localized hardcoded UI strings in plugin resources and reports
* Refactored code and related fixes
* Refresh caches on plugin install/uninstall
* Refactored `ApplyBrandSettings` middleware
* Refactored branding asset URL handling
* Updated delivery and receipt status handling
* Added UOM suffix to the quantity field
* Removed unnecessary theme
* Added Help section
* Refactored quantity field handling, added insufficient-stock tooltip
* Refactored product repeater disabled condition
* Added view-page actions to match edit pages
* Added create-option form for customer selection in quotations
* Normalized path separators in `translations:check` for Windows
* Added component availability status for Manufacturing Orders and MO readiness
* Added Playwright tests for the Inventory plugin
* Fixed missing `timeout` command handling on macOS/Windows
* Added authorization policy for inventory move lines and page-level access control for the Barcode launch page
* Improved badge wrapping in the Partners table

### 🐛 Fixes

* #1459 [fixed] - Removed static title on Website homepage/view pages
* #1458 [fixed] - Fixed Website content and RichEditor rendering issue
* #1456 [fixed] - Fixed default Time-off leave types not being shared across companies
* #1455 [fixed] - Fixed Project milestone company filter
* #1454 [fixed] - Fixed chatter message sorting issue
* #1453 [fixed] - Fixed Employee reporting company filter
* #1452 [fixed] - Fixed bank account company scope issue
* #1451 [fixed] - Fixed duplicate records on the Project dashboard widgets
* #1448 [fixed] - Fixed chatter auto-scroll issue
* #1447 [fixed] - Issue #1445 resolved - Fixed print delivery slip issue
* #1444 [fixed] - Fixed Accounts plugin uninstallation issue
* #1443 [fixed] - [Security] Removed publicly accessible `adminer.php` database admin tool from the public directory
* #1245 [fixed] - Job Title and Title fields now hidden for company-type partners (shown only for individuals)
* #1231 [fixed] - Fixed broken Facebook social link URL in Website plugin
* #1229 [fixed] - Archived records appearing in the "All" tab for Manufacturing Operations, Work Centers, and Bills of Materials
* #1225 [fixed] - Fixed inventory operation cancellation on sales orders
* #1220 [fixed] - Linked purchase order receipts to their order operations
* #1219 [fixed] - Navigation group labels now update correctly on locale switch
* #1216 [fixed] - Removed duplicate Auth import in LeaveAccrualLevel model
* #1442 [fixed] - Fixed missing pt_BR translations for field and operation resources
* #1441 [fixed] - Fixed bill of materials resource issue
* #1393 [fixed] - Fixed manufacturing plugin uninstall cleanup and reinstall consistency
* #1387 [fixed] - Fixed Arabic RTL PDF rendering issues (DomPDF + DejaVu font, weight/currency handling)
* #1296 [fixed] - Fixed manufacturing order consumption check for soft-deleted products and UOMs
* #1440 [fixed] - Fixed missing translations across the app
* #1437 [fixed] - Fixed a translation issue
* #1435 [fixed] - Issue #839 resolved
* #1434 [fixed] - Fixed chatter message issues
* #1426 [fixed] - Fixed chained inventory operations issue
* #1424 [fixed] - Fixed duplicate notification issue
* #1421 [fixed] - Fixed work order's custom operation name issue
* #1417 [fixed] - Fixed "Destination to Scrap Location" Playwright test
* #1413 [fixed] - Fixed product table reorder saving in inverted order
* #1412 [fixed] - Fixed create-button grouping issue
* #1410 [fixed] - Corrected scrap view label to "Scrap Location"
* #1408 [fixed] - Re-fixed issue #1397
* #1407 [fixed] - Fixed refund redirect to 404 page
* #1403 [fixed] - Fixed miscellaneous issues
* #1402 [fixed] - Purged orphaned chatter records on plugin uninstall
* #1401 [fixed] - Issue #1400 resolved
* #1395 [fixed] - Fixed a location issue
* #1394 [fixed] - Fixed a backorder issue
* #1391 [fixed] - Issue #1348 resolved
* #1390 [fixed] - Issue #1353 resolved
* #1389 [fixed] - Issue #1329 resolved
* #1384 [fixed] - Issue #1330 resolved
* #1383 [fixed] - Fixed broken blog image resizing issue
* #1382 [fixed] - [Security] Prevented unauthorized viewing/editing of chatter messages (IDOR)
* #1378 [fixed] - Fixed chatter issues
* #1376 [fixed] - Issue #1374 resolved
* #1375 [fixed] - Issue #1373 resolved
* #1366 [fixed] - Fixed a receipt issue
* #1365 [fixed] - Fixed an issue
* #1362 [fixed] - Issue #1353 resolved
* #1361 [fixed] - Issue #1326 resolved
* #1360 [fixed] - Issue #1333 resolved
* #1359 [fixed] - Issue #1335 resolved
* #1358 [fixed] - Issue #1347 resolved
* #1356 [fixed] - Issue #1350 resolved
* #1355 [fixed] - Issues #1348 and #1346 resolved
* #1344 [fixed] - Fixed an operation update issue
* #1342 [fixed] - Fixed a chatter UI issue
* #1340 [fixed] - Hid "Pick from" field when inventory is not tracked
* #1337 [fixed] - Fixed package selection issues in quantity creation
* #1324 [fixed] - Fixed an issue
* #1323 [fixed] - Fixed a customer authentication issue
* #1321 [fixed] - Fixed chatter issues
* #1320 [fixed] - Fixed location validation issues
* #1319 [fixed] - Issue #1235 resolved
* #1314 [fixed] - Issue #1233 resolved
* #1311 [fixed] - Issue #1236 resolved
* #1300 [fixed] - Issue #1230 resolved
* #1299 [fixed] - Fixed a package issue
* #1298 [fixed] - Fixed a package location issue
* #1297 [fixed] - Fixed an invoice policy issue
* #1295 [fixed] - Issue #1294 resolved
* #1291 [fixed] - Fixed chatter issues
* #1290 [fixed] - Fixed quotation messaging issues
* #1288 [fixed] - Fixed inventory warning issue when changing warehouse
* #1283 [fixed] - Fixed purchase order issues
* #1282 [fixed] - Fixed an issue
* #1281 [fixed] - Fixed validation issues
* #1280 [fixed] - Fixed sale order issues
* #1279 [fixed] - Fixed non-tracking product issues
* #1276 [fixed] - Fixed nested resource issues
* #1268 [fixed] - Fixed an inventory rule issue
* #1266 [fixed] - Fixed issues
* #1265 [fixed] - Fixed dropship print issue
* #1263 [fixed] - Validated BOM component product
* #1261 [fixed] - Fixed issues
* #1260 [fixed] - Fixed backorder settings issue
* #1259 [fixed] - Fixed issues
* #1258 [fixed] - Fixed backorder issues
* #1257 [fixed] - Fixed a backorder issue
* #1256 [fixed] - Fixed issues
* #1255 [fixed] - Fixed sale order warehouse selection
* #1252 [fixed] - Fixed inventory document creation issue when confirming sale order
* #1186 [fixed] - Issue #1170 resolved
