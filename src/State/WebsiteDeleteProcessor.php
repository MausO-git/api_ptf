<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Website;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class WebsiteDeleteProcessor implements ProcessorInterface
{
    public function __construct(
        private ProcessorInterface $processor,
        private ParameterBagInterface $params
    )
    {}

    /**
     * unlink les fichiers images liés à l'entité supprimée
     *
     * @param Website $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return void
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = [])
    {
        $uploadDir = $this->params->get('kernel.project_dir').'/public/uploads';

        //supprimer la cover
        if($data->getCover()) {
            $coverPath = $uploadDir.'/'.$data->getCover();
            if(file_exists($coverPath)) {
                unlink($coverPath);
            }
        }

        //supprimer le thumbnail
        if($data->getThumbnail()) {
            $thumbPath = $uploadDir.'/'.$data->getThumbnail();
            if(file_exists($thumbPath)) {
                unlink($thumbPath);
            }
        }

        //laisser L'API supprimer l'entité
        return $this->processor->process($data, $operation, $uriVariables, $context);
    }
}