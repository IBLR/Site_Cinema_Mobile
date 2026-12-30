<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Booking;
use App\Entity\BookingSnack;
use App\Entity\BookingTicket;
use App\Entity\Genre;
use App\Entity\Location;
use App\Entity\Movie;
use App\Entity\Screening;
use App\Entity\Snack;
use App\Entity\TicketType;
use App\Entity\User;
use App\Enum\BookingStatus;
use App\Enum\ScreeningStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly Connection $connection,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $this->resetAutoIncrements();

        $users = $this->loadUsers($manager);
        $ticketTypes = $this->loadTicketTypes($manager);
        $snacks = $this->loadSnacks($manager);
        $genres = $this->loadGenres($manager);
        $locations = $this->loadLocations($manager);
        $movies = $this->loadMovies($manager, $genres);
        $screenings = $this->loadScreenings($manager, $movies, $locations);
        $this->loadBookings($manager, $users, $screenings, $ticketTypes, $snacks);

        $manager->flush();
    }

    private function resetAutoIncrements(): void
    {
        // Temporarily commit Doctrine's active transaction because MySQL TRUNCATE causes an implicit commit
        $wasInTransaction = $this->connection->isTransactionActive();
        if ($wasInTransaction) {
            $this->connection->commit();
        }

        // Disable foreign key checks and truncate all tables (except migrations) to reset auto-increment IDs to 1
        $this->connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');

        foreach ($this->connection->fetchFirstColumn('SHOW TABLES') as $tableName) {
            if ($tableName !== 'doctrine_migration_versions') {
                $this->connection->executeStatement(sprintf('TRUNCATE TABLE `%s`', $tableName));
            }
        }

        $this->connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');

        // Restart the transaction expected by Doctrine FixturesBundle before flushing
        if ($wasInTransaction) {
            $this->connection->beginTransaction();
        }
    }

    /**
     * @return array<string, User>
     */
    private function loadUsers(ObjectManager $manager): array
    {
        $now = new \DateTimeImmutable();

        $admin = new User();
        $admin->setEmail('admin@cinema.test');
        $admin->setFirstName('Isabelle');
        $admin->setLastName('BLR');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setCreatedAt($now);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'password'));
        $manager->persist($admin);

        $customer = new User();
        $customer->setEmail('user@cinema.test');
        $customer->setFirstName('Hugo');
        $customer->setLastName('Chevalier');
        $customer->setCreatedAt($now);
        $customer->setPassword($this->passwordHasher->hashPassword($customer, 'password'));
        $manager->persist($customer);

        return [
            'admin' => $admin,
            'customer' => $customer,
        ];
    }

    /**
     * @return array<string, TicketType>
     */
    private function loadTicketTypes(ObjectManager $manager): array
    {
        $ticketsData = [
            'full' => ['Plein tarif', 1000, true],
            'reduced' => ['Tarif réduit (Étudiant / Senior / En situation de handicap)', 750, true],
            'child' => ['Moins de 14 ans', 550, true],
            'archived' => ['Tarif Pass Annuel', 1500, false],
        ];

        $ticketTypes = [];
        foreach ($ticketsData as $key => [$name, $price, $isActive]) {
            $ticket = new TicketType();
            $ticket->setName($name);
            $ticket->setPrice($price);
            $ticket->setIsActive($isActive);
            $manager->persist($ticket);
            $ticketTypes[$key] = $ticket;
        }

        return $ticketTypes;
    }

    /**
     * @return array<string, Snack>
     */
    private function loadSnacks(ObjectManager $manager): array
    {
        $snacksData = [
            'popcorn_sale' => ['Pop-corn salé (60 g)', 'Pop-corn croustillant légèrement salé, format rétro', 300, 45, true],
            'bretzels' => ['Mini-bretzels (50 g)', 'Bretzels dorés au four', 250, 30, true],
            'mms' => ['M&M\'s Peanut (45 g)', 'Cacahuètes enrobées de chocolat au lait', 250, 40, true],
            'dragibus' => ['Dragibus (40 g)', 'Bonbons tendres multicolores Haribo', 200, 50, true],
            'smarties' => ['Smarties (38 g)', 'Pastilles au chocolat croquantes en tube', 200, 35, true],
            'popcorn_sucre' => ['Pop-corn sucré (60 g)', 'Pop-corn caramélisé façon fête foraine', 300, 45, true],
            'caprisun' => ['Capri-Sun (20 cl)', 'Boisson fruitée multivitaminée avec paille', 200, 60, true],
            'orangina' => ['Orangina bouteille verre (25 cl)', 'La célèbre bouteille ronde et sa pulpe d\'orange', 300, 0, true],
            'curly' => ['Curly Cacahuète (50 g)', 'Biscuits soufflés croustillants à la cacahuète', 250, 0, false],
        ];

        $snacks = [];
        foreach ($snacksData as $key => [$name, $description, $price, $stock, $isActive]) {
            $snack = new Snack();
            $snack->setName($name);
            $snack->setDescription($description);
            $snack->setPrice($price);
            $snack->setStock($stock);
            $snack->setIsActive($isActive);
            $manager->persist($snack);
            $snacks[$key] = $snack;
        }

        return $snacks;
    }

    /**
     * @return array<string, Genre>
     */
    private function loadGenres(ObjectManager $manager): array
    {
        $genreNames = [
            'scifi' => 'Science-Fiction',
            'action' => 'Action',
            'adventure' => 'Aventure',
            'family' => 'Famille',
            'animation' => 'Animation',
            'comedy' => 'Comédie',
            'drama' => 'Drame',
            'thriller' => 'Thriller',
        ];

        $genres = [];
        foreach ($genreNames as $key => $name) {
            $genre = new Genre();
            $genre->setName($name);
            $manager->persist($genre);
            $genres[$key] = $genre;
        }

        return $genres;
    }

    /**
     * @return array<string, Location>
     */
    private function loadLocations(ObjectManager $manager): array
    {
        $locationsData = [
            'bonnelles' => ['Bonnelles', '78830', 'Place du Château - Parc Municipal', true],
            'saint_arnoult' => ['Saint-Arnoult-en-Yvelines', '78730', 'Parking du Complexe Sportif - Rue de la Remarde', true],
            'ablis' => ['Ablis', '78660', 'Place des Fêtes - Rue Pierre Trouvé', true],
            'inactive' => ['Bullion', '78830', 'Place de la Mairie', false],
        ];

        $locations = [];
        foreach ($locationsData as $key => [$city, $postalCode, $address, $isActive]) {
            $location = new Location();
            $location->setCity($city);
            $location->setPostalCode($postalCode);
            $location->setAddress($address);
            $location->setIsActive($isActive);
            $manager->persist($location);
            $locations[$key] = $location;
        }

        return $locations;
    }
    /**
     * @param array<string, Genre> $genres
     * @return array<string, Movie>
     */
    private function loadMovies(ObjectManager $manager, array $genres): array
    {
        $moviesData = [
            'fifth_element' => [
                'Le Cinquième Élément',
                'Au XXIIIe siècle, Korben Dallas, chauffeur de taxi new-yorkais, croise la route de Leeloo, une mystérieuse jeune femme détenant la clé pour sauver la Terre.',
                126,
                1997,
                true,
                [$genres['scifi'], $genres['action']],
            ],
            'terminator_2' => [
                'Terminator 2 : Le Jugement dernier',
                'Un cyborg venu du futur est chargé de protéger le jeune John Connor contre un prototype de Terminator bien plus avancé et quasi indestructible.',
                137,
                1991,
                true,
                [$genres['scifi'], $genres['action']],
            ],
            'et' => [
                'E.T., l\'extra-terrestre',
                'Une amitié extraordinaire naît entre Elliott, un garçon solitaire de dix ans, et un gentil extra-terrestre égaré sur Terre qu\'il tente d\'aider à rentrer chez lui.',
                115,
                1982,
                true,
                [$genres['scifi'], $genres['family']],
            ],
            'goonies' => [
                'Les Goonies',
                'Une bande de jeunes amis découvre une vieille carte au trésor dans un grenier et se lance dans une aventure souterraine semée d\'embûches pour sauver leur quartier.',
                114,
                1985,
                true,
                [$genres['adventure'], $genres['family']],
            ],
            'roger_rabbit' => [
                'Qui veut la peau de Roger Rabbit',
                'Dans le Hollywood de 1947 où humains et Toons cohabitent, un détective privé bourru doit innocenter Roger Rabbit, accusé à tort de meurtre.',
                104,
                1988,
                true,
                [$genres['animation'], $genres['comedy']],
            ],
            'jumanji' => [
                'Jumanji',
                'Deux enfants découvrent un jeu de société magique qui libère un homme piégé depuis vingt-six ans ainsi qu\'une horde de créatures de la jungle dans leur ville.',
                104,
                1995,
                true,
                [$genres['adventure'], $genres['family']],
            ],
            'indiana_jones' => [
                'Indiana Jones et la Dernière Croisade',
                'L\'archéologue Indiana Jones part sur les traces de son père disparu alors qu\'ils tentent tous deux de retrouver le légendaire Saint Graal avant les nazis.',
                127,
                1989,
                true,
                [$genres['adventure'], $genres['action']],
            ],
            'dead_poets' => [
                'Le Cercle des poètes disparus',
                'En 1959, un professeur de littérature aux méthodes anticonformistes inspire ses élèves d\'un lycée strict à saisir chaque instant et penser par eux-mêmes.',
                128,
                1989,
                true,
                [$genres['drama']],
            ],
            'silence_lambs' => [
                'Le Silence des agneaux',
                'Une jeune stagiaire du FBI sollicite l\'aide du brillant mais dangereux psychiatre cannibale Hannibal Lecter pour traquer un autre tueur en série.',
                118,
                1991,
                true,
                [$genres['thriller']],
            ],
            'back_to_the_future' => [
                'Retour vers le futur',
                'Accidentellement propulsé en 1955 à bord d\'une DeLorean modifiée, le lycéen Marty McFly doit tout faire pour provoquer la rencontre de ses futurs parents afin de sauver sa propre existence.',
                116,
                1985,
                true,
                [$genres['scifi'], $genres['adventure']],
            ],
            'die_hard' => [
                'Piège de cristal',
                'Le policier new-yorkais John McClane se retrouve seul pour affronter un groupe de terroristes ayant pris en otage tout un gratte-ciel de Los Angeles le soir de Noël.',
                132,
                1988,
                false,
                [$genres['action'], $genres['thriller']],
            ],
        ];

        $movies = [];
        foreach ($moviesData as $key => [$title, $synopsis, $duration, $releaseYear, $isActive, $movieGenres]) {
            $movie = new Movie();
            $movie->setTitle($title);
            $movie->setSynopsis($synopsis);
            $movie->setDurationMinutes($duration);
            $movie->setReleaseYear($releaseYear);
            $movie->setIsActive($isActive);
            foreach ($movieGenres as $genre) {
                $movie->addGenre($genre);
            }
            $manager->persist($movie);
            $movies[$key] = $movie;
        }

        return $movies;
    }
    /**
     * @param array<string, Movie> $movies
     * @param array<string, Location> $locations
     * @return array<string, Screening>
     */
    private function loadScreenings(ObjectManager $manager, array $movies, array $locations): array
    {
        // Week 1 : Bonnelles (Wednesday -> Sunday)
        $w1Wed = new \DateTimeImmutable('next wednesday');
        $w1Thu = $w1Wed->modify('+1 day');
        $w1Fri = $w1Wed->modify('+2 days');
        $w1Sat = $w1Wed->modify('+3 days');
        $w1Sun = $w1Wed->modify('+4 days');

        // Week 2 : Saint-Arnoult-en-Yvelines (Wednesday -> Sunday)
        $w2Wed = $w1Wed->modify('+7 days');
        $w2Thu = $w2Wed->modify('+1 day');
        $w2Fri = $w2Wed->modify('+2 days');
        $w2Sat = $w2Wed->modify('+3 days');
        $w2Sun = $w2Wed->modify('+4 days');

        // Week 3 : Ablis (Wednesday -> Sunday)
        $w3Wed = $w1Wed->modify('+14 days');
        $w3Thu = $w3Wed->modify('+1 day');
        $w3Fri = $w3Wed->modify('+2 days');
        $w3Sat = $w3Wed->modify('+3 days');
        $w3Sun = $w3Wed->modify('+4 days');

        $lastWeek = new \DateTimeImmutable('-7 days');

        // Mobile cinema truck capacity: 40 seats
        $screeningsData = [
            // =========================================================================
            // WEEK 1 : BONNELLES (Wednesday -> Sunday - 13:30, 17:30, 21:00)
            // =========================================================================
            'bonnelles_wed_1330' => [$movies['goonies'], $locations['bonnelles'], $w1Wed->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'bonnelles_wed_1730' => [$movies['back_to_the_future'], $locations['bonnelles'], $w1Wed->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'bonnelles_wed_2100' => [$movies['fifth_element'], $locations['bonnelles'], $w1Wed->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            'bonnelles_thu_1330' => [$movies['et'], $locations['bonnelles'], $w1Thu->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'bonnelles_thu_1730' => [$movies['jumanji'], $locations['bonnelles'], $w1Thu->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'bonnelles_thu_2100' => [$movies['terminator_2'], $locations['bonnelles'], $w1Thu->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            'bonnelles_fri_1330' => [$movies['roger_rabbit'], $locations['bonnelles'], $w1Fri->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'bonnelles_fri_1730' => [$movies['indiana_jones'], $locations['bonnelles'], $w1Fri->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'bonnelles_fri_2100' => [$movies['silence_lambs'], $locations['bonnelles'], $w1Fri->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            'bonnelles_sat_1330' => [$movies['jumanji'], $locations['bonnelles'], $w1Sat->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'bonnelles_sat_1730' => [$movies['dead_poets'], $locations['bonnelles'], $w1Sat->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'bonnelles_sat_2100' => [$movies['back_to_the_future'], $locations['bonnelles'], $w1Sat->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            'bonnelles_sun_1330' => [$movies['back_to_the_future'], $locations['bonnelles'], $w1Sun->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'bonnelles_sun_1730' => [$movies['fifth_element'], $locations['bonnelles'], $w1Sun->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'bonnelles_sun_2100' => [$movies['indiana_jones'], $locations['bonnelles'], $w1Sun->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            // =========================================================================
            // WEEK 2 : SAINT-ARNOULT-EN-YVELINES (Wednesday -> Sunday - 13:30, 17:30, 21:00)
            // =========================================================================
            'st_arnoult_wed_1330' => [$movies['roger_rabbit'], $locations['saint_arnoult'], $w2Wed->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'st_arnoult_wed_1730' => [$movies['indiana_jones'], $locations['saint_arnoult'], $w2Wed->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'st_arnoult_wed_2100' => [$movies['dead_poets'], $locations['saint_arnoult'], $w2Wed->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            'st_arnoult_thu_1330' => [$movies['goonies'], $locations['saint_arnoult'], $w2Thu->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'st_arnoult_thu_1730' => [$movies['fifth_element'], $locations['saint_arnoult'], $w2Thu->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'st_arnoult_thu_2100' => [$movies['silence_lambs'], $locations['saint_arnoult'], $w2Thu->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            'st_arnoult_fri_1330' => [$movies['jumanji'], $locations['saint_arnoult'], $w2Fri->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'st_arnoult_fri_1730' => [$movies['back_to_the_future'], $locations['saint_arnoult'], $w2Fri->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'st_arnoult_fri_2100' => [$movies['terminator_2'], $locations['saint_arnoult'], $w2Fri->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            'st_arnoult_sat_1330' => [$movies['et'], $locations['saint_arnoult'], $w2Sat->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'st_arnoult_sat_1730' => [$movies['goonies'], $locations['saint_arnoult'], $w2Sat->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'st_arnoult_sat_2100' => [$movies['fifth_element'], $locations['saint_arnoult'], $w2Sat->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            'st_arnoult_sun_1330' => [$movies['indiana_jones'], $locations['saint_arnoult'], $w2Sun->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'st_arnoult_sun_1730' => [$movies['roger_rabbit'], $locations['saint_arnoult'], $w2Sun->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'st_arnoult_sun_2100' => [$movies['back_to_the_future'], $locations['saint_arnoult'], $w2Sun->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            // =========================================================================
            // WEEK 3 : ABLIS (Wednesday -> Sunday - 13:30, 17:30, 21:00)
            // =========================================================================
            'ablis_wed_1330' => [$movies['jumanji'], $locations['ablis'], $w3Wed->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'ablis_wed_1730' => [$movies['et'], $locations['ablis'], $w3Wed->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'ablis_wed_2100' => [$movies['terminator_2'], $locations['ablis'], $w3Wed->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            'ablis_thu_1330' => [$movies['back_to_the_future'], $locations['ablis'], $w3Thu->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'ablis_thu_1730' => [$movies['dead_poets'], $locations['ablis'], $w3Thu->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'ablis_thu_2100' => [$movies['indiana_jones'], $locations['ablis'], $w3Thu->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            'ablis_fri_1330' => [$movies['goonies'], $locations['ablis'], $w3Fri->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'ablis_fri_1730' => [$movies['roger_rabbit'], $locations['ablis'], $w3Fri->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'ablis_fri_2100' => [$movies['fifth_element'], $locations['ablis'], $w3Fri->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            'ablis_sat_1330' => [$movies['et'], $locations['ablis'], $w3Sat->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'ablis_sat_1730' => [$movies['jumanji'], $locations['ablis'], $w3Sat->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'ablis_sat_2100' => [$movies['silence_lambs'], $locations['ablis'], $w3Sat->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            'ablis_sun_1330' => [$movies['dead_poets'], $locations['ablis'], $w3Sun->setTime(13, 30), 40, ScreeningStatus::Scheduled],
            'ablis_sun_1730' => [$movies['back_to_the_future'], $locations['ablis'], $w3Sun->setTime(17, 30), 40, ScreeningStatus::Scheduled],
            'ablis_sun_2100' => [$movies['terminator_2'], $locations['ablis'], $w3Sun->setTime(21, 0), 40, ScreeningStatus::Scheduled],

            // =========================================================================
            // SPECIFIC TEST CASES (Canceled session & past session)
            // =========================================================================
            'cancelled_screening' => [$movies['back_to_the_future'], $locations['bonnelles'], $w1Wed->modify('-1 day')->setTime(21, 0), 40, ScreeningStatus::Cancelled],
            'past_screening' => [$movies['back_to_the_future'], $locations['bonnelles'], $lastWeek->setTime(21, 0), 40, ScreeningStatus::Scheduled],
        ];

        $screenings = [];
        foreach ($screeningsData as $key => [$movie, $location, $startTime, $maxCapacity, $status]) {
            $screening = new Screening();
            $screening->setMovie($movie);
            $screening->setLocation($location);
            $screening->setDateTime($startTime);
            $endTime = $startTime->modify(sprintf('+%d minutes', $movie->getDurationMinutes() + 15));
            $screening->setEndTime($endTime);
            $screening->setMaxCapacity($maxCapacity);
            $screening->setStatus($status);
            $manager->persist($screening);
            $screenings[$key] = $screening;
        }

        return $screenings;
    }

    /**
     * @param array<string, User> $users
     * @param array<string, Screening> $screenings
     * @param array<string, TicketType> $ticketTypes
     * @param array<string, Snack> $snacks
     */
    private function loadBookings(
        ObjectManager $manager,
        array $users,
        array $screenings,
        array $ticketTypes,
        array $snacks
    ): void {
        $customer = $users['customer'];

        // 1. Paid upcoming booking for Hugo (2 tickets + snacks)
        $booking1 = new Booking();
        $booking1->setUser($customer);
        $booking1->setScreening($screenings['bonnelles_wed_2100']);
        $booking1->setBookingReference('RETRO-' . strtoupper(substr(md5('booking1'), 0, 8)));
        $booking1->setCustomerEmail($customer->getEmail());
        $booking1->setCustomerFirstName($customer->getFirstName());
        $booking1->setCustomerLastName($customer->getLastName());
        $booking1->setStatus(BookingStatus::Paid);
        $booking1->setCreatedAt(new \DateTimeImmutable('-1 day'));
        $booking1->setPaidAt(new \DateTimeImmutable('-1 day +2 minutes'));
        $booking1->setTicketSentAt(new \DateTimeImmutable('-1 day +3 minutes'));
        $booking1->setTotalAmount(3000);
        $manager->persist($booking1);

        $t1 = new BookingTicket();
        $t1->setTicketType($ticketTypes['full']);
        $t1->setTicketName($ticketTypes['full']->getName());
        $t1->setQuantity(2);
        $t1->setUnitPrice($ticketTypes['full']->getPrice());
        $booking1->addBookingTicket($t1);
        $manager->persist($t1);

        $s1 = new BookingSnack();
        $s1->setSnack($snacks['popcorn_sucre']);
        $s1->setSnackName($snacks['popcorn_sucre']->getName());
        $s1->setQuantity(2);
        $s1->setUnitPrice($snacks['popcorn_sucre']->getPrice());
        $booking1->addBookingSnack($s1);
        $manager->persist($s1);

        $s2 = new BookingSnack();
        $s2->setSnack($snacks['caprisun']);
        $s2->setSnackName($snacks['caprisun']->getName());
        $s2->setQuantity(2);
        $s2->setUnitPrice($snacks['caprisun']->getPrice());
        $booking1->addBookingSnack($s2);
        $manager->persist($s2);

        // 2. Paid past booking for Hugo (tests past bookings history)
        $booking2 = new Booking();
        $booking2->setUser($customer);
        $booking2->setScreening($screenings['past_screening']);
        $booking2->setBookingReference('RETRO-' . strtoupper(substr(md5('booking2'), 0, 8)));
        $booking2->setCustomerEmail($customer->getEmail());
        $booking2->setCustomerFirstName($customer->getFirstName());
        $booking2->setCustomerLastName($customer->getLastName());
        $booking2->setStatus(BookingStatus::Paid);
        $booking2->setCreatedAt(new \DateTimeImmutable('-10 days'));
        $booking2->setPaidAt(new \DateTimeImmutable('-10 days +1 minute'));
        $booking2->setTicketSentAt(new \DateTimeImmutable('-10 days +2 minutes'));
        $booking2->setTotalAmount(1000);
        $manager->persist($booking2);

        $t2 = new BookingTicket();
        $t2->setTicketType($ticketTypes['reduced']);
        $t2->setTicketName($ticketTypes['reduced']->getName());
        $t2->setQuantity(1);
        $t2->setUnitPrice($ticketTypes['reduced']->getPrice());
        $booking2->addBookingTicket($t2);
        $manager->persist($t2);

        $s3 = new BookingSnack();
        $s3->setSnack($snacks['mms']);
        $s3->setSnackName($snacks['mms']->getName());
        $s3->setQuantity(1);
        $s3->setUnitPrice($snacks['mms']->getPrice());
        $booking2->addBookingSnack($s3);
        $manager->persist($s3);

        // 3. Cancelled booking for Hugo (tests capacity exclusion)
        $booking3 = new Booking();
        $booking3->setUser($customer);
        $booking3->setScreening($screenings['bonnelles_wed_1330']);
        $booking3->setBookingReference('RETRO-' . strtoupper(substr(md5('booking3'), 0, 8)));
        $booking3->setCustomerEmail($customer->getEmail());
        $booking3->setCustomerFirstName($customer->getFirstName());
        $booking3->setCustomerLastName($customer->getLastName());
        $booking3->setStatus(BookingStatus::Cancelled);
        $booking3->setCreatedAt(new \DateTimeImmutable('-2 days'));
        $booking3->setTotalAmount(1000);
        $manager->persist($booking3);

        $t3 = new BookingTicket();
        $t3->setTicketType($ticketTypes['full']);
        $t3->setTicketName($ticketTypes['full']->getName());
        $t3->setQuantity(1);
        $t3->setUnitPrice($ticketTypes['full']->getPrice());
        $booking3->addBookingTicket($t3);
        $manager->persist($t3);
    }
}
