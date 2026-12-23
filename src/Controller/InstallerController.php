<?php

namespace App\Controller;

use App\Form\InstallDBType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InstallerController extends AbstractController implements InitializableControllerInterface
{
    private string $installedFile;

    private string $envLocalFile;

    public function initialize(Request $request): ?Response
    {
        // Just in case someone wants to try to hack it.
        $this->installedFile = $this->getParameter('kernel.project_dir').'/var/installed.lock';
        $this->envLocalFile = $this->getParameter('kernel.project_dir').'/.env.local';

        // Application is already installed
        if (file_exists($this->installedFile)) {
            $url = $this->generateUrl('app_default');

            return new RedirectResponse($url);
        }

        return null;
    }

    #[Route('/installer', name: 'app_installer')]
    public function index(): Response
    {
        // $this->initalizeFiles();

        return $this->render('installer/index.html.twig', [
            'controller_name' => 'InstallerController',
        ]);
    }

    #[Route('/installer/config/db', name: 'app_installer_db_config')]
    public function configurations(Request $request, Filesystem $filesystem): Response
    {
        // $this->initalizeFiles();
        $form = $this->createForm(InstallDBType::class, []);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $content = $filesystem->exists($this->envLocalFile)
                ? file_get_contents($this->envLocalFile) : '';

            $data = $form->getData();
            $newVarName = 'DATABASE_URL';
            $newVarValue = "mysql://{$data['dbuser']}:{$data['dbpass']}@{$data['dbhost']}:3306/{$data['dbname']}?charset=utf8mb4";

            // Check if the variable already exists and replace it, or append it
            $pattern = "/^{$newVarName}=.*/m";
            $newLine = "{$newVarName}='{$newVarValue}'";

            if (preg_match($pattern, $content)) {
                $content = preg_replace($pattern, $newLine, $content);
            } else {
                $content .= "\n".$newLine."\n";
            }

            try {
                file_put_contents($this->envLocalFile, $content);
            } catch (\Exception $e) {
                $webUser = 'unknown';

                if (function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
                    $userInfo = posix_getpwuid(posix_geteuid());
                    $webUser = $userInfo['name'] ?? 'unknown';
                }

                $this->addFlash('error',
                    sprintf(
                        'Cannot create or write .env.local file. Please make sure the file exists and is writable by the web server user (%s).  Please click here to retry',
                        $webUser
                    )
                );

                return $this->redirectToRoute(
                    'app_installer_db_config',
                    [],
                    Response::HTTP_SEE_OTHER
                );

                // return $this->render('installer/error.html.twig', [
                //     'currentPath' => 'app_installer_db_config',
                // ]);
            }
        }

        return $this->render('installer/dbconfig.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/installer/admin', name: 'app_installer_admin')]
    public function admin(): Response
    {

        return $this->render('installer/admin.html.twig', [
            'controller_name' => 'InstallerController',
        ]);
    }

    #[Route('/installer/finished', name: 'app_installer_finished')]
    public function finished(): Response
    {
        // The installation lock file.  Without this file, the system will run the installer.
        file_put_contents(
            $this->installedFile,
            // $this->getParameter('kernel.project_dir').'/var/installed.lock',
            date(DATE_ATOM)
        );

        return $this->render('installer/index.html.twig', [
            'controller_name' => 'InstallerController',
        ]);
    }
}
