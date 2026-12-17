<?php

namespace App\Shared\Command;

use App\Shared\Entity\PoemRoster;
use App\Shared\Repository\PoemRepository;
use App\Shared\Service\MarginPoems;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:poems:freeze', description: 'Freeze published poems tagged margin for a UTC quarter.')]
final class FreezePoemsCommand extends Command
{
    public function __construct(private PoemRepository $poems, private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('edition', InputArgument::REQUIRED, 'Quarter start, e.g. 2026-12');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $edition = $input->getArgument('edition');
        $current = MarginPoems::edition(new \DateTimeImmutable());
        if (!preg_match('/^\d{4}-(03|06|09|12)$/D', $edition) || $edition < $current) {
            $output->writeln('Choose the current or a future UTC quarter.');
            return Command::INVALID;
        }
        // A carried-forward roster is also frozen once the quarter starts.
        $rosters = $this->em->getRepository(PoemRoster::class);
        $first = $rosters->findOneBy([], ['edition' => 'ASC']);
        if (($edition === $current && $first && $first->edition <= $current) || $rosters->find($edition)) {
            $output->writeln('This roster is already frozen.');
            return Command::FAILURE;
        }
        [$pool] = MarginPoems::collect($this->poems->findPublished());
        if (!$pool) {
            $output->writeln('No published poems with text tagged margin.');
            return Command::FAILURE;
        }
        $this->em->persist(new PoemRoster($edition, array_keys($pool)));
        $this->em->flush();
        $output->writeln(sprintf('Frozen %d poems for %s.', count($pool), $edition));
        return Command::SUCCESS;
    }
}
