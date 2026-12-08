# User guide

How the store and purchasing office use the application. Screens appear in the menu according to a user's role.

## Setting up
1. Settings: factory name, address and logo (printed on delivery notes and statements).
2. Users and roles: one account per person.
3. Master data: units, categories, materials (set a reorder level to be warned), suppliers, buyers. Materials, suppliers and buyers can be loaded from CSV.
4. Store locations.
5. Opening stock: Stock, then Import. Columns: material, location, quantity, unit_price (taka), date (YYYY-MM-DD), ownership, order, shade_lot, certification, certificate_number. A material that already has stock history is refused, so a file cannot be loaded twice.

## Everyday work
| Job | Where | Who approves |
|-----|-------|--------------|
| Plan an order | Orders: breakdown, bill of materials, order plan | - |
| Ask to buy | Requisitions | Store manager or general manager |
| Buy | Purchase orders | General manager |
| Receive goods | Check-in; goods enter stock on approval | Store manager |
| Inspect, move, return to supplier | Lots | - |
| Issue to a section, office or outside | Issue requests, then issue; print the delivery note from the issue | Store manager |
| Take leftovers back | Issues | - |
| Receive finished goods and scrap | Finished goods and scrap | - |
| Correct a count or write off damage | Lots, then Adjustments | General manager |
| Pay or receive money | Payments; wrong entries are reversed, not edited | General manager |
| See what is owed | Ageing and statements | - |
| Stock movement, age and value | Reports | - |

Lot labels with QR codes are printed from Lots (all rows on screen) or from one lot.

## Shared store computers
1. Create a user for the computer, give it the storekeeper role and tick "Shared store computer".
2. Each staff member sets a PIN under their profile (or an administrator sets it on the user).
3. The computer signs in once. Before saving anything, a person chooses their name and enters the PIN. Entries are recorded in their name for 5 minutes or until they press Done.

Five wrong PINs lock it for 15 minutes; a new PIN set by an administrator unlocks it at once. A shared computer can never approve anything.

## Demonstration data
On a demonstration installation only (it refuses to run in production or where buyers exist):
```sh
docker compose exec -T php php artisan db:seed --class=DemoSeeder
```
