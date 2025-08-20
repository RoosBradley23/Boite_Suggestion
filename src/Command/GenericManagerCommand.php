<?php

namespace App\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// the name of the command is what users type after "php bin/console"
#[AsCommand(name: 'app:generic-manager', description: 'To use generic manager service.')]
class GenericManagerCommand extends Command
{

    public function __construct(
        private HttpClientInterface $httpClient,
        private UrlGeneratorInterface $urlGeneratorInterface
    )
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setHelp('This command allows you to use generic manager service.');
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $body = [
            'code' => 'code',
            'libelle' => 'libelle',
            'description' => 'description'
        ];
        $url = $this->urlGeneratorInterface->generate('app_generic_add', ['entity' => 'Poste'], UrlGeneratorInterface::ABSOLUTE_URL);
        $response = $this->httpClient->request(
            "POST",
            $url,
            [
                'body' => $body
            ]
        );
        $content = $response->getContent();
        dd($content);
    }
}