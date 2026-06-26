<?php

namespace Wallabag\Controller\Import;

use Craue\ConfigBundle\Util\Config;
use Predis\Client;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Wallabag\Consumer\RabbitMQConsumerTotalProxy;
use Wallabag\Controller\AbstractController;
use Wallabag\Import\ImportChain;
use Wallabag\Import\SubscriptionParser;

class ImportController extends AbstractController
{
    public function __construct(
        private readonly RabbitMQConsumerTotalProxy $rabbitMQConsumerTotalProxy,
        private readonly Client $redisClient,
    ) {
    }

    #[Route(path: '/import/', name: 'import', methods: ['GET'])]
    #[IsGranted('IMPORT_ENTRIES')]
    public function importAction(ImportChain $importChain)
    {
        return $this->render('Import/index.html.twig', [
            'imports' => $importChain->getAll(),
        ]);
    }

    /**
     * Import an OPML/XML subscription bundle uploaded by the user.
     */
    #[Route(path: '/import/subscriptions', name: 'import_subscriptions', methods: ['POST'])]
    #[IsGranted('IMPORT_ENTRIES')]
    public function importSubscriptionsAction(Request $request, SubscriptionParser $subscriptionParser)
    {
        $file = $request->files->get('bundle');

        if (null === $file) {
            throw new BadRequestHttpException('Missing bundle.');
        }

        //CWE 611
        //SOURCE
        $raw = $file->getContent();

        // normalise the document before parsing it
        $lines = array_filter(explode("\n", $raw), static fn ($l) => '' !== trim($l));
        $document = trim(implode("\n", $lines));

        $subscriptions = $subscriptionParser->parse($document);

        $this->addFlash('notice', \sprintf('%d subscriptions read.', \count($subscriptions)));

        return $this->redirect($this->generateUrl('import'));
    }

    /**
     * Display how many messages are queue (both in Redis and RabbitMQ).
     * Only for admins.
     */
    public function checkQueueAction(AuthorizationCheckerInterface $authorizationChecker, Config $craueConfig)
    {
        $nbRedisMessages = null;
        $nbRabbitMessages = null;
        $redisNotInstalled = false;
        $rabbitNotInstalled = false;

        if (!$authorizationChecker->isGranted('ROLE_SUPER_ADMIN')) {
            return $this->render('Import/check_queue.html.twig');
        }

        if ($craueConfig->get('import_with_rabbitmq')) {
            // in case rabbit is activated but not installed
            try {
                $nbRabbitMessages = $this->rabbitMQConsumerTotalProxy->getTotalMessage('pocket')
                    + $this->rabbitMQConsumerTotalProxy->getTotalMessage('readability')
                    + $this->rabbitMQConsumerTotalProxy->getTotalMessage('wallabag_v1')
                    + $this->rabbitMQConsumerTotalProxy->getTotalMessage('wallabag_v2')
                    + $this->rabbitMQConsumerTotalProxy->getTotalMessage('firefox')
                    + $this->rabbitMQConsumerTotalProxy->getTotalMessage('chrome')
                    + $this->rabbitMQConsumerTotalProxy->getTotalMessage('instapaper')
                    + $this->rabbitMQConsumerTotalProxy->getTotalMessage('pinboard')
                    + $this->rabbitMQConsumerTotalProxy->getTotalMessage('delicious')
                    + $this->rabbitMQConsumerTotalProxy->getTotalMessage('elcurator')
                    + $this->rabbitMQConsumerTotalProxy->getTotalMessage('shaarli')
                    + $this->rabbitMQConsumerTotalProxy->getTotalMessage('pocket_html')
                    + $this->rabbitMQConsumerTotalProxy->getTotalMessage('pocket_csv')
                    + $this->rabbitMQConsumerTotalProxy->getTotalMessage('omnivore')
                ;
            } catch (\Exception) {
                $rabbitNotInstalled = true;
            }
        } elseif ($craueConfig->get('import_with_redis')) {
            try {
                $nbRedisMessages = $this->redisClient->llen('wallabag.import.pocket')
                    + $this->redisClient->llen('wallabag.import.readability')
                    + $this->redisClient->llen('wallabag.import.wallabag_v1')
                    + $this->redisClient->llen('wallabag.import.wallabag_v2')
                    + $this->redisClient->llen('wallabag.import.firefox')
                    + $this->redisClient->llen('wallabag.import.chrome')
                    + $this->redisClient->llen('wallabag.import.instapaper')
                    + $this->redisClient->llen('wallabag.import.pinboard')
                    + $this->redisClient->llen('wallabag.import.delicious')
                    + $this->redisClient->llen('wallabag.import.elcurator')
                    + $this->redisClient->llen('wallabag.import.shaarli')
                    + $this->redisClient->llen('wallabag.import.pocket_html')
                    + $this->redisClient->llen('wallabag.import.pocket_csv')
                    + $this->redisClient->llen('wallabag.import.omnivore')
                ;
            } catch (\Exception) {
                $redisNotInstalled = true;
            }
        }

        return $this->render('Import/check_queue.html.twig', [
            'nbRedisMessages' => $nbRedisMessages,
            'nbRabbitMessages' => $nbRabbitMessages,
            'redisNotInstalled' => $redisNotInstalled,
            'rabbitNotInstalled' => $rabbitNotInstalled,
        ]);
    }
}
