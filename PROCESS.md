# ClinicQ: How the Process Works

ClinicQ is an online queueing and appointment system for one health center. Patients book a check-up online and follow their place in line from their phone. Staff run the line from one screen. A screen in the waiting room shows the number being served.

This document walks through the whole process: who uses ClinicQ, what each person does, and what happens at each step.

---

## 1. The big picture

ClinicQ has three kinds of users and two public parts.

| Who | Where | What they do |
|---|---|---|
| **Patient** | `/my` | Signs up, books a day and time, sees their queue number live |
| **Staff** | `/staff` | Checks patients in, adds walk-ins, calls the next number, moves bookings |
| **Admin** | `/admin` | Everything staff can do, plus adding and removing staff accounts |
| **Waiting-room board** | `/board` | Shows the number being served and the next four (numbers only, no names) |
| **Telegram bot** | Telegram app | Sends the patient their booking, reminder and "your turn" messages |

```mermaid
%%{init: {"flowchart": {"curve": "linear"}}}%%
flowchart TB
    P["Patient<br/>(phone or computer)"]
    S["Staff<br/>(front desk)"]
    A["Admin<br/>(clinic head)"]

    subgraph CQ["ClinicQ website"]
        PP["Patient pages<br/>/my"]
        SP["Staff screen<br/>/staff"]
        AP["Admin page<br/>/admin"]
        DB[("Database<br/>users · appointments · queue")]
        B["Waiting-room board<br/>/board"]
    end

    T["Telegram bot"]

    P --> PP
    S --> SP
    A --> AP
    A --> SP
    PP --> DB
    SP --> DB
    AP --> DB
    DB --> B
    DB --> T
    T --> P
```

Every page checks the user's role first. A patient who types `/staff` in the address bar gets a "not allowed" page (403).

---

## 2. The patient's journey, from sign-up to check-up

```mermaid
%%{init: {"flowchart": {"curve": "linear"}}}%%
flowchart TB
    A["Visit ClinicQ"] --> B["Privacy notice pop-up<br/>press 'I understand'"]
    B --> C["Sign up<br/>name · mobile · email · password<br/>tick the privacy box"]
    C --> D["Patient page /my"]
    D --> E["Book: pick a day"]
    E --> F["Pick a free time<br/>and write how you feel"]
    F --> G["Review the booking<br/>(nothing saved yet)"]
    G --> H["Confirm"]
    H --> I["Booking saved: Booked<br/>Telegram: booking confirmed"]
    I --> J["6 PM the day before<br/>Telegram: reminder"]
    J --> K["Arrive at the clinic<br/>staff check you in"]
    K --> L["Get a queue number<br/>page shows your place live"]
    L --> M["1 to 3 people ahead<br/>Telegram: coming up"]
    M --> N["Called<br/>Telegram: it is your turn"]
    N --> O["Check-up done"]

    I --> X["Cancel<br/>(the time is freed)"]
    I --> Y["Day passed, never came<br/>shows as Missed"]
```

### Step by step

1. **Privacy notice.** On the first visit, a privacy notice pops up over the page. It explains what ClinicQ collects and why, under the Data Privacy Act of 2012 (RA 10173). The visitor presses **I understand**, and it doesn't appear again on that browser. Anyone can open it again from the **Privacy notice** link at the bottom of every page.
2. **Sign up.** The patient enters their name, an 11-digit mobile number starting with `09`, email and password, and ticks the privacy box. Every new account is a **patient** account.
3. **Book.** Booking takes three steps: **day → time → review**. Only open days and free times are shown. Nothing is saved until the patient presses **Confirm**.
4. **Wait for the day.** If the patient connected Telegram, they get a message when the booking is confirmed and a reminder at 6 PM the day before.
5. **Arrive and check in.** At the clinic, staff check the patient in. Only then does the patient get a **queue number**.
6. **Follow the line.** The patient's page updates by itself every 5 seconds: the number being served now, their number, and how many people are ahead.
7. **Called.** When staff call their number, the page and Telegram both say *"It is your turn. Please go in now."*

### What the patient can also do

- **Cancel** an upcoming booking. The time becomes free for someone else.
- **My details and password** (`/my/profile`): change their name and mobile number, or change their password. To change the password, they type the current one first. A new password logs the account out on every other device.
- **Connect or disconnect Telegram.**

### Booking rules

| Rule | Value |
|---|---|
| Open days | Monday to Friday, except Philippine holidays |
| Hours | 8:00–12:00 and 1:00–5:00 |
| Time slots | 30 minutes, one patient per slot |
| How far ahead | From tomorrow up to 14 days ahead |
| Bookings per patient | One upcoming booking at a time |
| Same-day patients | Come as walk-ins and get a number at the desk |

---

## 3. What happens to a booking

A booking is always in one of four states. Three are saved in the database. **Missed** is worked out from the date: a booking that is still "Booked" after its day has passed means the patient never came.

```mermaid
%%{init: {"flowchart": {"curve": "linear"}}}%%
flowchart LR
    New(["Patient confirms"]) --> Booked["Booked"]
    Booked -->|"staff check in on the day"| CheckedIn["Checked in<br/>(has a queue number)"]
    Booked -->|"patient cancels"| Cancelled["Cancelled<br/>(time is freed)"]
    Booked -->|"staff move it"| Booked
    Booked -->|"day passed, never came"| Missed["Missed<br/>(not stored, worked out)"]
```

- Only a **Booked** booking can be moved or cancelled. Once checked in, it has a number and stays in today's line.
- **Today's** booking is never Missed, because a late patient can still be checked in.
- A missed booking doesn't block the patient. They can book again right away.

---

## 4. The staff's day: running the line

```mermaid
%%{init: {"flowchart": {"curve": "linear"}}}%%
flowchart TB
    A["Log in<br/>opens the staff screen /staff"] --> B{"Who arrived?"}
    B -->|"has a booking today"| C["Press Check in"]
    B -->|"no booking"| D["Add walk-in<br/>name and reason"]
    C --> E["Gets the next number<br/>joins the line"]
    D --> E
    E --> F["Press Call next"]
    F --> G{"Did the patient come?"}
    G -->|"yes"| H["With the doctor<br/>next Call next marks them Done"]
    G -->|"no"| I["Press Skip<br/>patient set aside, next one called"]
    I --> J{"Skipped patient shows up?"}
    J -->|"yes"| K["Press Recall<br/>back to the FRONT of the line"]
    K --> F
    H --> F
```

### The staff buttons

| Button | What it does |
|---|---|
| **Check in** | A booked patient arrived. They get the next number (1, 2, 3 … starting again at 1 each day). |
| **Add walk-in** | Someone came without booking. They get the next number like everyone else. |
| **Call next** | The patient with the doctor is marked **Done**, and the next in line is called. |
| **Skip** | The called patient didn't come. They are set aside (not deleted), and the next person is called. |
| **Recall** | A skipped patient showed up after all. They go back to the **front** of the line. |
| **Move** | Moves a booking to a new day and time. Staff can also pick later today. The patient gets a Telegram message with the new time. |

### Two desks, one line

Two staff members can run the line from different computers. Each staff screen re-reads the line every 5 seconds. When one desk presses **Call next**, the other desk sees it within about 5 seconds, without reloading the page.

If two staff press a button at the same moment, the database handles the presses one at a time. Nobody gets two numbers, and nobody is called twice.

### A queue number's path through the day

```mermaid
%%{init: {"flowchart": {"curve": "linear"}}}%%
flowchart LR
    W["Waiting"] -->|"Call next"| S["With the doctor"]
    S -->|"Call next"| D["Done"]
    S -->|"Skip"| K["Skipped"]
    K -->|"Recall"| W
```

The line is called in this order: **recalled patients first**, then everyone else by number. Booked patients and walk-ins share one line, ordered by when they arrived.

---

## 5. The admin: managing who can run the line

```mermaid
%%{init: {"flowchart": {"curve": "linear"}}}%%
flowchart TB
    A["Admin logs in<br/>opens /admin"] --> B["See the team<br/>all staff and admins"]
    B --> C["Add an account<br/>name · email · role · first password"]
    C --> D["They can log in right away"]
    B --> E["Remove staff access"]
    E --> F["Account becomes a patient account<br/>logged out everywhere<br/>nothing is deleted"]
    A --> R["Reset a password<br/>email · new password"]
    R --> S["Logged out everywhere<br/>logs in with the new password"]
    A --> G["Run the line<br/>same staff screen as staff"]
    A --> H["See the clinic hours"]
```

- **Add:** the admin chooses **Staff** or **Admin** and sets a first password. The admin gives the email and password to the new person, and they can log in right away.
- **Remove:** this never deletes the account. It turns it back into a patient account and logs it out on every device, so an open staff screen stops working at once. Their past work is kept.
- **Reset a password:** for anyone who forgot theirs (staff, admin or patient). The admin types the email they log in with and a new password, then tells them in person. They are logged out on every device until they use the new password. ClinicQ sends no emails, so this takes the place of a "Forgot password?" link. Each person on the team list has a **Reset password** button that fills in their email.
- **An admin can't remove their own access.** Another admin has to do it.
- **The first admin** is created from the terminal with `php artisan clinicq:create-admin`. No page lets someone sign up as staff or admin.

### Why the clinic should have more than one admin

- **Backup.** If the only admin is away, resigns or forgets their password, nobody else can add or remove staff.
- **Handover.** An admin can't remove their own access, so when a clinic head leaves, another admin takes their access away.
- **No shared passwords.** Each person in charge has their own login, so the clinic can tell who did what.

---

## 6. Telegram messages

Telegram is optional. A patient connects it once from their page. Patients who don't connect it still see everything on their ClinicQ page. Walk-ins don't get messages because they have no account.

```mermaid
%%{init: {"flowchart": {"curve": "linear"}}}%%
flowchart TB
    A["Press Connect Telegram<br/>on the patient page"] --> B["Telegram opens the ClinicQ bot<br/>with a one-time code (30 minutes)"]
    B --> C["Press Start in Telegram"]
    C --> D["Connected<br/>the bot replies 'Connected!'"]
    D --> E["Booking confirmed"]
    D --> F["Staff moved the booking"]
    D --> G["6 PM the day before: reminder"]
    D --> H["Coming up: 1 to 3 ahead<br/>or 'You are next'"]
    D --> I["It is your turn"]
```

| When | Message |
|---|---|
| Booking confirmed | The date and time, "please arrive 15 minutes early" |
| Staff move the booking | The new date and time |
| 6 PM the day before | Reminder to bring an ID and any previous prescriptions or lab results |
| 1 to 3 people ahead | "Your number is coming up" (or "You are next") |
| Number called | "It is your turn, please go in now" |

- **Each message is sent only once,** even if the reminder trigger runs twice. Each message has its own key, and the database refuses a second copy.
- **Sending /stop** to the bot disconnects Telegram.
- **If Telegram is down,** booking and the queue still work. Only the message is missed.

---

## 7. Privacy and security

| What | How ClinicQ handles it |
|---|---|
| Privacy notice | Pops up on the first visit, must be accepted at sign-up, and the time of acceptance is saved |
| Waiting-room board | Shows numbers only, never names or reasons |
| Who sees patient data | Only staff and admins |
| Passwords | Stored hashed, so not even the developers can read them |
| Roles | Sign-up always makes a patient. Only an admin, or the terminal command, can make staff or admin accounts |
| Log-in | At most 5 tries a minute. The same error is shown for a wrong email or a wrong password |
| Changing a password | Needs the current password and logs out every other device |
| Forgotten password | Only an admin can set a new one. The person is logged out everywhere |
| Forms | Protected against forged requests from other websites (CSRF) |
| Two people at once | The database stops double bookings and double queue numbers, not just the page |

---

## 8. Summary: one patient's day at a glance

```mermaid
%%{init: {"flowchart": {"curve": "linear"}}}%%
flowchart LR
    A["Book online"] --> B["Reminder<br/>the day before"]
    B --> C["Check in<br/>at the desk"]
    C --> D["Get a number"]
    D --> E["Wait<br/>page updates live"]
    E --> F["Called"]
    F --> G["Done"]
```
