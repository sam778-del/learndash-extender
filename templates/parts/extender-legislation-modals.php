<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="subject_law_wrapper modal fade" id="subject_law" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered">
     <div class="modal-content">
       <button class="explanation_close" class="text05" type="button" data-dismiss="modal" aria-label="Close">
         <i class="fal fa-times"></i>
       </button>
       <div class="modal-body">
         <div class="text-center">
           <h3 class="text02 font700" id="legislation-course-title" style="direction:rtl;">נושא, חוק</h3>
         </div>
         <div class="text-center" id="legislation-download-wrap" style="display:none; margin-bottom:15px;">
           <a href="#" id="legislation-download-btn" target="_blank" class="training_btn bg1" style="display:inline-flex; align-items:center; gap:8px;">
             <i class="fas fa-file-pdf"></i> להורדת מקבץ חקיקה
           </a>
         </div>
         <div class="subject_law_table table-responsive scrollable-content">
           <table class="table mt_15">
             <tbody id="legislation-quiz-list">
               <tr class="quiz-loading">
                 <td class="text-center" colspan="4">
                    <p>טוען...</p>
                 </td>
               </tr>
             </tbody>
           </table>
         </div>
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

.subject_law_table .table {
    direction: rtl;
    text-align: right;
}

.subject_law_table .table td:nth-child(1) {
    max-width: 350px;
    word-wrap: break-word;
    overflow-wrap: break-word;
}

@media (max-width: 768px) {
    .subject_law_table .table td:nth-child(1) {
      max-width: 250px;
    }
}

.text03 {
    display: flex;
    align-items: flex-start;
    direction: rtl;
    gap: 8px;
}

.text03 span {
    flex-shrink: 0;
    margin-top: 2px;
}
</style>

<script>
$(document).ready(function($) {
   $('#subject_law').on('show.bs.modal', function(e) {
      var button = $(e.relatedTarget);
      var courseId = button.data('course-id');
      var courseTitle = button.data('course-title');
      var modal = $(this);
      
      modal.find('#legislation-course-title').text(courseTitle);
      var quizList = modal.find('#legislation-quiz-list');
      
      quizList.html('<tr><td class="text-center" colspan="4"><p>טוען...</p></td></tr>');
      
      $.ajax({
         url: ld_interactive_data.root + 'ld-interactive/v1/course-quizzes/' + courseId,
         method: 'GET',
         data: { type: 'true_false' },
         beforeSend: function(xhr) {
               xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
         },
         success: function(response) {
               quizList.empty();
               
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
                     var completedText = (quiz.status.status === 'completed')
                        ? quiz.total + '/' + quiz.total + ' נענו'
                        : quiz.completed + '/' + quiz.total + ' נענו';

                     var correctAnswersCell = '';
                     if (quiz.status.status === 'completed') {
                        correctAnswersCell = 
                              '<td>' +
                                 '<p class="text04">' + quiz.status.score+ '/' + quiz.total + ' נענו נכון</p>' +
                              '</td>';
                     } else {
                        correctAnswersCell =
                           '<td>' +'</td>'; 
                     }

                     var actionButtons = '';
                     if (quiz.status.status === 'completed') {
                        var repracticeUrl = quiz.url + (quiz.url.includes('?') ? '&' : '?') + 'repratice=1';
                        actionButtons = '<a href="' + repracticeUrl + '" class="training_btn bg1">אימון חוזר</a>';
                        if (quiz.result_url) {
                           actionButtons += ' <a href="' + quiz.result_url + '" class="training_btn mt-2 bg2" style="margin-right:5px;">תוצאות</a>';
                        }
                     } else if (quiz.status.status === 'in-progress') {
                        actionButtons = '<a href="' + quiz.url + '" class="training_btn bg1">המשך אימון</a>';
                     } else {
                        actionButtons = '<a href="' + quiz.url + '" class="training_btn bg1">התחלת אימון</a>';
                     }

                     quizList.append(
                        '<tr>' +
                              '<td>' +
                                 '<p class="text03">' +
                                    '<span class="' + (quiz.status.status === 'completed' ? 'active' : '') + '">' +
                                          '<i class="far fa-check"></i>' +
                                    '</span>' + quiz.title +
                                 '</p>' +
                              '</td>' +
                              '<td class="text-right">' +
                                 '<p class="text04">' + completedText + '</p>' +
                              '</td>' +
                              correctAnswersCell +
                              '<td class="d-flex flex-column">' +
                                 actionButtons +
                              '</td>' +
                        '</tr>'
                     );
                  });
               } else {
                  modal.find('.modal-content').addClass('auto-height');
                  modal.find('.scrollable-content').css('max-height', 'none');
                  
                  quizList.append(
                     '<tr>' +
                     '<td class="text-center" colspan="4">' +
                     '<p>אין קווזים זמינים עבור קורס זה</p>' +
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
                  '<td class="text-center" colspan="4">' +
                  '<p>שגיאה בטעינת הנתונים</p>' +
                  '</td>' +
                  '</tr>'
               );
         }
      });
   });
   
   $('#subject_law').on('hidden.bs.modal', function() {
      var modal = $(this);
      modal.find('.modal-content').removeClass('auto-height');
      modal.find('.scrollable-content').css('max-height', '320px');
   });
});
</script>