<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="topic_wrapper modal fade" id="topic" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
        <button class="explanation_close" class="text05" type="button" data-dismiss="modal" aria-label="Close">
          <i class="fal fa-times"></i>
        </button>
         <div class="modal-body">
            <div class="text-center">
               <h3 class="text02 font700" id="course-title" style="direction:rtl;">נושא 1</h3>
            </div>
            <div class="topic_table table-responsive scrollable-content">
               <table class="table mt_30">
                 <tbody id="quiz-list">
                   <tr class="quiz-loading">
                     <td class="text-center" colspan="2">
                        <p>טוען...</p>
                     </td>
                   </tr>
                 </tbody>
               </table>
            </div>
         </div>
         <div class="mix_learn_content" id="topic-legislation-wrap" style="display:none;">
            <p><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon11.png" alt="icon11"><span>לצורך פתרון השאלות במקבצים אלה מומלץ להיעזר בקובץ החקיקה</span></p>
            <a class="training_btn bg1" href="#" target="_blank" id="topic-legislation-btn"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon10.png" alt="icon10">להורדת מקבץ חקיקה</a>
         </div>
    </div>
  </div>
</div>

<div class="mix_learn_wrapper topic_wrapper modal fade" id="mix_learn" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
        <button class="explanation_close" class="text05" type="button" data-dismiss="modal" aria-label="Close">
          <i class="fal fa-times"></i>
        </button>
         <div class="modal-body">
            <div class="text-center">
               <h3 class="text02 font700">Mix & Learn</h3>
            </div>
            <div class="topic_table table-responsive">
               <table class="table mt_30">
                 <tbody>
                   <tr>
                     <td class="text-right">
                        <div class="d-flex align-items-center">
                           <p class="text03 font700 ml_28">אימון מספר 1</p>
                           <p>0/20 שאלות</p>
                        </div>
                     </td>
                     <td class="text-left">
                        <a href="#" class="training_btn bg1">התחלת אימון</a>
                     </td>
                   </tr>
                   <tr>
                     <td class="text-right">
                        <div class="d-flex align-items-center">
                           <p class="text03 font700 ml_28">אימון מספר 2</p>
                           <p>4/20 שאלות</p>
                        </div> 
                     </td>
                     <td class="text-left">
                        <a href="#" class="training_btn bg1">המשך אימון</a>
                     </td>
                   </tr>
                   <tr>
                     <td class="text-right">
                        <div class="d-flex align-items-center">
                           <p class="text03 font700 ml_28">אימון מספר 3</p>
                           <p>20/20 שאלות</p>
                        </div>
                     </td>
                     <td class="text-left">
                        <a href="#" class="training_btn bg1">צפלצפיה בדו"ח תחקור</a>
                     </td>
                   </tr>
                 </tbody>
               </table>
            </div>
         </div>
         <div class="mix_learn_content">
            <p><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon11.png" alt="icon11"><span>לצורך פתרון השאלות במקבצים אלה מומלץ להיעזר בקובץ החקיקה</span></p>
            <a class="training_btn bg1" href="#"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon10.png" alt="icon10">הורדת קובץ החקיקה</a>
         </div>
    </div>
  </div>
</div>

<style>
.scrollable-content {
    max-height: 320px;
    overflow-y: auto;
    padding-right: 0;
    box-sizing: border-box;
    scrollbar-width: thin;
    scrollbar-color: #555 transparent;
}

.scrollable-content::-webkit-scrollbar {
    width: 8px;
    background: transparent;
}

.scrollable-content::-webkit-scrollbar-track {
    background: transparent;
    border-radius: 10px;
}

.scrollable-content::-webkit-scrollbar-thumb {
    background: #555;
    border-radius: 10px;
    transition: background 0.3s;
}

.scrollable-content::-webkit-scrollbar-thumb:hover {
    background: #333;
}

.modal-content.auto-height .scrollable-content {
    max-height: none;
    overflow-y: visible;
}

@media (max-width: 768px) {
    .scrollable-content {
        max-height: 250px;
        padding-right: 0;
    }
    .scrollable-content::-webkit-scrollbar {
        width: 6px;
    }
}

.scrollable-content {
    transition: max-height 0.3s ease-in-out;
}

.topic_table .table {
    direction: rtl;
    text-align: right;
}

.quiz-print-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 10px;
    font-size: 13px;
    background: transparent;
    border: 1px solid #FFE2AF;
    color: #343a40;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    margin-left: 10px;
}

.quiz-print-btn:hover {
    background: #FFE2AF;
    color: #343a40;
}

.quiz-print-btn i {
    font-size: 14px;
}
</style>

<script>
$(document).ready(function($) {
   $('#topic').on('show.bs.modal', function(e) {
      var button = $(e.relatedTarget);
      var courseId = button.data('course-id');
      var courseTitle = button.data('course-title');
      var modal = $(this);
      
      modal.find('#course-title').text(courseTitle);
      var quizList = modal.find('#quiz-list');
      
      quizList.html('<tr><td class="text-center" colspan="2"><p>טוען...</p></td></tr>');
      
      var activeTab = $('.nav .nav-link.active').attr('data-attr') || '01';
      var tabTags = [];
      if (activeTab === '01') { tabTags = ['דיוני','פרק הדין הדיוני']; }
      else if (activeTab === '02') { tabTags = ['מהותי','פרק הדין המהותי']; }

      $.ajax({
         url: ld_interactive_data.root + 'ld-interactive/v1/course-quizzes/' + courseId,
         method: 'GET',
         data: {
            tags: tabTags,
            type: ''
         },
         beforeSend: function(xhr) {
            xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
         },
         success: function(response) {
               quizList.empty();

               var $legWrap = modal.find('#topic-legislation-wrap');
               var $legTopWrap = modal.find('#topic-legislation-top-wrap');
               if (response.legislation_file_url) {
                  modal.find('#topic-legislation-btn').attr('href', response.legislation_file_url);
                  modal.find('#topic-legislation-btn-top').attr('href', response.legislation_file_url);
                  $legWrap.show();
                  $legTopWrap.show();
               } else {
                  $legWrap.hide();
                  $legTopWrap.hide();
               }
               
               if(response.quizzes && response.quizzes.length > 0) {
                  var quizCount = response.quizzes.length;
                  var modalContent = modal.find('.modal-content');
                  var scrollableContent = modal.find('.scrollable-content');
                  
                  if (quizCount <= 3) {
                     modalContent.addClass('auto-height');
                     scrollableContent.css('max-height', 'none');
                  } else {
                     modalContent.removeClass('auto-height');
                     scrollableContent.css('max-height', '350px');
                  }
                  
                  $.each(response.quizzes, function(index, quiz) {
                     var btnText = 'התחלת אימון';
                     
                     if(quiz.status.status === 'in-progress') {
                           btnText = 'המשך אימון';
                     } else if(quiz.status.status === 'completed') {
                           btnText = 'לצפייה בדו"ח תחקור';
                     }
                     
                     var quizLink = quiz.url;
                     var score = 0;
                     if(quiz.status.status === 'completed' && quiz.result_url) {
                        quizLink = quiz.result_url;
                        score = quiz.status.score;
                     }

                     quizList.append(
                           '<tr>' +
                           '<td class="text-right">' +
                           '<div class="d-flex align-items-center">' +
                           '<p class="text03 font700 ml_28">' +
                              ' <a href="' + quiz.print_url + '" class="quiz-print-btn" target="_blank" data-quiz-id="' + quiz.id + '">' +
                                 '<i class="fa fa-print"></i>' +
                              '</a>' +
                              quiz.title +
                           '</p>' +
                           '<p>' + score + '/' + quiz.total + ' שאלות</p>' +
                           '</div>' +
                           '</td>' +
                           '<td class="text-left">' +
                           '<a href="' + quizLink + '" class="training_btn bg1">' + btnText + '</a>' +
                           '</td>' +
                           '</tr>'
                     );
                  });
               } else {
                  modal.find('.modal-content').addClass('auto-height');
                  modal.find('.scrollable-content').css('max-height', 'none');
                  
                  quizList.append(
                     '<tr>' +
                     '<td class="text-center" colspan="2">' +
                     '<p>אין קוויזים זמינים עבור קורס זה</p>' +
                     '</td>' +
                     '</tr>'
                  );
               }
         },
         error: function() {
               modal.find('.modal-content').addClass('auto-height');
               modal.find('.scrollable-content').css('max-height', 'none');
               
               quizList.html(
                  '<tr>' +
                  '<td class="text-center" colspan="2">' +
                  '<p>שגיאה בטעינת הנתונים</p>' +
                  '</td>' +
                  '</tr>'
               );
         }
      });
   });
   
   $('#topic').on('hidden.bs.modal', function() {
      var modal = $(this);
      modal.find('.modal-content').removeClass('auto-height');
      modal.find('.scrollable-content').css('max-height', '320px');
      modal.find('#topic-legislation-wrap').hide();
      modal.find('#topic-legislation-top-wrap').hide();
   });
});
</script>