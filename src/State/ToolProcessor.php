<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Tools;
use App\Repository\ToolsRepository;
use App\Service\ImageService;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ToolProcessor implements ProcessorInterface
{
    public function __construct(
        private ProcessorInterface $processor,
        private ParameterBagInterface $params,
        private ImageService $imageService,
        private RequestStack $requestStack,
        private ValidatorInterface $validator,
        private ToolsRepository $toolsRepository
    )
    {}

    /**
     * Remplis les champs dans la BDD et effectue le traitement de l'image
     *
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariable
     * @param array $context
     * @return void
     */
    public function process(mixed $data, Operation $operation, array $uriVariable = [], array $context = [])
    {
        $request = $this->requestStack->getCurrentRequest();

        $spoofedMethod = $request->request->get('_method');

        //verifier si spoofing sinon créer l'entité
        if($spoofedMethod === 'PUT') {
            $operationName = 'put';

            //charger l'entité
            $id = $uriVariable['id'] ?? null;
            if($id) {
                $data = $this->toolsRepository->find($id);
            }

            if(!$data) {
                throw new \Exception("Tool introuvable pour le PUT");
            }
        } else {
            $operationName = $operation->getName();
        }

        if($data === null) {
            $data = new Tools();
        }

        //Hydratation manuelle
        $data->setName($request->request->get('name'));

        //Validation manuelle
        $violations= $this->validator->validate($data);
        if(count($violations) > 0) {
            throw new ValidationFailedException($data, $violations);
        }

        //Gestion du File
        $file = $request->files->get('imageFile');

        if($spoofedMethod !== 'PUT' && !$file) {
            throw new \Exception("imageFile est obligateoir lors du POST");
        }

        // Ignorer le traitement d'image si PUT/PATCH sans nouveau fichier
        if($operationName === 'put' && !$file) {
            return $this->processor->process($data, $operation, $uriVariable, $context);
        }

        //Traitement de l'image
        if($data instanceof Tools && $file instanceof UploadedFile) {
            $uploadDir = $this->params->get('kernel.project_dir').'/public/uploads';

            $result = $this->imageService->processImage(
                $file,
                $uploadDir,
                1,
                1
            );

            //supression ancienne image
            if($data->getImageUrl() && file_exists($uploadDir.'/'.$data->getImageUrl())) {
                unlink($uploadDir.'/'.$data->getImageUrl());
            }
            //suppression minia
            if($data->getThumbnail() && file_exists($uploadDir.'/'.$data->getThumbnail())) {
                unlink($uploadDir.'/'.$data->getThumbnail());
            }

            //maj des champs
            $data->setImageUrl($result['cover']);
            $data->setThumbnail($result['thumbnail']);
        }

        return $this->processor->process($data, $operation, $uriVariable, $context);
    }
}