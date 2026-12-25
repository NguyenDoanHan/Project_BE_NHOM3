 <!-- Navbar Start -->
 <div class="container-fluid p-0">
     <nav class="navbar navbar-expand-lg bg-dark navbar-dark py-2 py-lg-0 px-lg-5">
         <a href="index.html" class="navbar-brand d-block d-lg-none">
             <h1 class="m-0 display-4 text-uppercase text-primary">Biz<span class="text-white font-weight-normal">News</span></h1>
         </a>
         <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
             <span class="navbar-toggler-icon"></span>
         </button>
         <div class="collapse navbar-collapse justify-content-between px-0 px-lg-3" id="navbarCollapse">
             <div class="navbar-nav mr-auto py-0">
                 <a href="index.php" class="nav-item nav-link active">Home</a>
                 <?php
                    $getAllCates = $category->getAllCates();
                    foreach ($getAllCates as $value) :
                    ?>
                     <a href="category.php?cate_id=<?php echo $value['id'] ?>" class="nav-item nav-link"><?php echo $value['name'] ?></a>
                 <?php endforeach ?>
             </div>
             <div class="input-group ml-auto d-none d-lg-flex" style="width: 100%; max-width: 300px;">
                 <form action="result.php" method="get">
                     <input type="text" name="keyword" class="form-control border-0" placeholder="Keyword">
                     <div class="input-group-append">
                         <button type="submit" class="input-group-text bg-primary text-dark border-0 px-3"><i class="fa fa-search"></i></button>
                     </div>
                 </form>
             </div>
         </div>
     </nav>
 </div>
 <!-- Navbar End -->