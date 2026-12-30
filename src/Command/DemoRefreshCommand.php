<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\BookingRepository;
use App\Repository\ScreeningRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:demo:refresh',
    description: 'Reschedules expired tour weeks in the future to keep the demo catalog active.',
)]
class DemoRefreshCommand extends Command
{
    public function __construct(
        private readonly ScreeningRepository $screeningRepository,
        private readonly BookingRepository $bookingRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $now = new \DateTimeImmutable();

        $screenings = $this->screeningRepository->findBy([], ['dateTime' => 'ASC']);

        if ($screenings === []) {
            $io->warning('No screenings found in database.');
            return Command::SUCCESS;
        }

        // 1. Identify the past screening linked to the historical booking so it stays in the past
        $pastHistoryScreeningId = null;
        foreach ($this->bookingRepository->findAll() as $booking) {
            $screening = $booking->getScreening();
            if ($screening !== null && $screening->getDateTime() < $now) {
                $pastHistoryScreeningId = $screening->getId();
                break;
            }
        }

        // 2. Group screenings by ISO week (year + week number)
        $weeks = [];
        foreach ($screenings as $screening) {
            if ($screening->getId() === $pastHistoryScreeningId) {
                continue;
            }

            $weekKey = $screening->getDateTime()->format('o-W');
            $weeks[$weekKey][] = $screening;
        }

        // 3. Identify weeks where all screenings have ended
        $expiredWeeks = [];
        $latestScreeningDate = null;

        foreach ($weeks as $weekKey => $weekScreenings) {
            $isWeekFinished = true;

            foreach ($weekScreenings as $screening) {
                if ($latestScreeningDate === null || $screening->getDateTime() > $latestScreeningDate) {
                    $latestScreeningDate = $screening->getDateTime();
                }

                if ($screening->getEndTime() >= $now) {
                    $isWeekFinished = false;
                }
            }

            if ($isWeekFinished) {
                $expiredWeeks[$weekKey] = $weekScreenings;
            }
        }

        if ($expiredWeeks === []) {
            $io->success('All tour weeks are still active or upcoming.');
            return Command::SUCCESS;
        }

        // 4. Compute anchor Wednesday after the latest scheduled screening
        $nextWednesday = (new \DateTimeImmutable('next wednesday'))->setTime(0, 0);
        if ($latestScreeningDate !== null && $latestScreeningDate > $now) {
            $anchorWednesday = $latestScreeningDate->modify('next wednesday')->setTime(0, 0);
        } else {
            $anchorWednesday = $nextWednesday;
        }

        // 5. Reschedule each expired week after the current schedule
        $updatedCount = 0;
        foreach ($expiredWeeks as $weekScreenings) {
            $firstDayOfExpiredWeek = $weekScreenings[0]->getDateTime()->modify('wednesday this week')->setTime(0, 0);
            $daysDiff = (int) $firstDayOfExpiredWeek->diff($anchorWednesday)->format('%r%a');

            if ($daysDiff > 0) {
                $modifier = sprintf('+%d days', $daysDiff);
                foreach ($weekScreenings as $screening) {
                    $screening->setDateTime($screening->getDateTime()->modify($modifier));
                    $screening->setEndTime($screening->getEndTime()->modify($modifier));
                    $updatedCount++;
                }
            }

            $anchorWednesday = $anchorWednesday->modify('+7 days');
        }

        $this->entityManager->flush();

        $io->success(sprintf(
            '%d expired week(s) rescheduled (%d screenings updated).',
            count($expiredWeeks),
            $updatedCount
        ));

        return Command::SUCCESS;
    }
}
