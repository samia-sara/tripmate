# TripMate

A web app for planning group trips, made as a group project for CSE370 Database Systems. Everything a group needs lives in one place, from the plan to the bill.

![TripMate home page](screenshots/home.png)

## Features

- Browse trips or start your own
- Plan the itinerary day by day
- Set up transport and pick your seat
- Split shared expenses and see who owes what
- Decide together with polls and group chat
- Rate the people you travelled with
- Admin approval before anyone can organize a trip

| Itinerary | Seat selection |
|---|---|
| ![Itinerary](screenshots/itinerary.png) | ![Seat selection](screenshots/seats.png) |

| Shared expenses | Group chat |
|---|---|
| ![Shared expenses](screenshots/expenses.png) | ![Group chat](screenshots/chat.png) |

## Built with

PHP, MySQL, HTML and CSS. The database has 15 related tables.

## Run it

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Put this folder in `xampp/htdocs` and name it `tripmate`.
3. Open `http://localhost/phpmyadmin`, go to **Import** and choose `sql/tripmate.sql`.
4. Open `http://localhost/tripmate`.

Register with any email ending in `@g.bracu.ac.bd`. No email is sent, so a made-up one works.

To approve organizers, use **Admin Login** with this demo account:

- Email: `admin@g.bracu.ac.bd`
- Password: `tripmate-demo`

This is a course project meant to run on your own computer. Change the admin password before putting it online.
